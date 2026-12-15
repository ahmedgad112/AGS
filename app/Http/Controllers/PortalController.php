<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Enums\QuotationStatus;
use App\Models\Attachment;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\ProjectUpdate;
use App\Models\Quotation;
use App\Services\AttachmentService;
use App\Services\PaperService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What a client may see of their own work. Every record is found through the signed-in client, so
 * anything that is not theirs, or was never sent to them, does not exist here. Only the fields named
 * below leave the database: no costs, referral companies, internal notes or drafts.
 */
class PortalController extends Controller
{
    public function __construct(private PaperService $paper, private AttachmentService $attachments) {}

    public function home(Request $request): Response
    {
        $client = $this->clientOf($request);

        // An account that is not linked to a client yet only gets a welcome.
        if ($client === null) {
            return Inertia::render('Dashboard');
        }

        return Inertia::render('portal/Home', [
            'projects' => $this->projects($client)->latest('id')->get()->map(fn (Project $project): array => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'status' => $project->status->value,
                'progress' => $project->progress,
                'due_on' => $project->due_on?->toDateString(),
            ]),
            'invoices' => $this->invoices($client)->latest('id')->get()->map(fn (Invoice $invoice): array => $this->paper->invoiceRow($invoice)),
            'quotations' => $this->quotations($client)->latest('id')->get()->map(fn (Quotation $quotation): array => $this->paper->quotationRow($quotation)),
            'contracts' => $this->contracts($client)->with('attachments')->latest('id')->get()->map(fn (Contract $contract): array => [
                ...$this->paper->contractRow($contract),
                'files' => $contract->attachments->map(fn (Attachment $file): array => ['id' => $file->id, 'name' => $file->original_name]),
            ]),
        ]);
    }

    public function project(Request $request, int $project): Response
    {
        $project = $this->projects($this->client($request))->findOrFail($project);

        return Inertia::render('portal/Project', [
            'project' => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'status' => $project->status->value,
                'progress' => $project->progress,
                'start_on' => $project->start_on?->toDateString(),
                'due_on' => $project->due_on?->toDateString(),
                'notes' => $project->getAttribute('client_notes'),
            ],
            'milestones' => $project->milestones()->where('client_visible', true)->orderBy('due_on')->get()
                ->map(fn (ProjectMilestone $milestone): array => [
                    'id' => $milestone->id,
                    'title' => $milestone->title,
                    'description' => $milestone->getAttribute('description'),
                    'due_on' => $milestone->due_on?->toDateString(),
                    'progress' => $milestone->progress,
                ]),
            'updates' => $project->updates()->where('client_visible', true)->latest('id')->get()
                ->map(fn (ProjectUpdate $update): array => [
                    'id' => $update->id,
                    'title' => $update->title,
                    'body' => $update->body,
                    'created_at' => $update->created_at->toIso8601String(),
                ]),
            'files' => $project->attachments()->where('client_visible', true)->get()
                ->map(fn (Attachment $file): array => ['id' => $file->id, 'name' => $file->original_name]),
        ]);
    }

    public function projectFile(Request $request, int $project, int $attachment): StreamedResponse
    {
        $project = $this->projects($this->client($request))->findOrFail($project);

        return $this->attachments->download($project->attachments()->where('client_visible', true)->findOrFail($attachment));
    }

    public function invoice(Request $request, int $invoice): Response
    {
        $invoice = $this->invoices($this->client($request))->findOrFail($invoice);

        return Inertia::render('admin/invoices/Print', [...$this->paper->invoice($invoice), 'back' => route('dashboard'), 'readonly' => true]);
    }

    public function quotation(Request $request, int $quotation): Response
    {
        $quotation = $this->quotations($this->client($request))->findOrFail($quotation);

        return Inertia::render('admin/quotations/Print', [...$this->paper->quotation($quotation), 'back' => route('dashboard'), 'readonly' => true]);
    }

    public function contract(Request $request, int $contract): Response
    {
        $contract = $this->contracts($this->client($request))->findOrFail($contract);

        return Inertia::render('admin/contracts/Print', [...$this->paper->contract($contract), 'back' => route('dashboard'), 'readonly' => true]);
    }

    public function contractFile(Request $request, int $contract, int $attachment): StreamedResponse
    {
        $contract = $this->contracts($this->client($request))->findOrFail($contract);

        return $this->attachments->download($contract->attachments()->findOrFail($attachment));
    }

    /** The client record behind a signed-in account. Staff have none here, whatever they are linked to. */
    private function clientOf(Request $request): ?Client
    {
        $user = $request->user();

        $preview = $request->session()->get(ClientPreviewController::KEY);

        if ($preview !== null && $user->isSuperAdmin()) {
            return Client::where('id', $preview)->first();
        }

        return $user->isStaff() ? null : Client::where('user_id', $user->id)->first();
    }

    private function client(Request $request): Client
    {
        $client = $this->clientOf($request);
        abort_if($client === null, 403);

        return $client;
    }

    /** @return Builder<Project> */
    private function projects(Client $client): Builder
    {
        return Project::where('client_id', $client->id);
    }

    /** @return Builder<Invoice> */
    private function invoices(Client $client): Builder
    {
        // Money is still owed on an archived project, so its invoices stay.
        return Invoice::whereNull('cancelled_at')->whereNotNull('published_at')->whereHas('project', fn (Builder $query) => $query->withTrashed()->where('client_id', $client->id));
    }

    /** @return Builder<Quotation> */
    private function quotations(Client $client): Builder
    {
        return Quotation::where('client_id', $client->id)
            ->whereIn('status', [QuotationStatus::Sent, QuotationStatus::Accepted, QuotationStatus::Rejected]);
    }

    /** @return Builder<Contract> */
    private function contracts(Client $client): Builder
    {
        return Contract::where('party_type', 'client')->where('client_id', $client->id)
            ->whereIn('status', [ContractStatus::Sent, ContractStatus::Accepted]);
    }
}
