<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContractStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContractRequest;
use App\Models\Attachment;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Quotation;
use App\Services\AttachmentService;
use App\Services\ContractService;
use App\Services\PaperService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContractController extends Controller
{
    public function __construct(private ContractService $contracts, private AttachmentService $attachments) {}

    public function index(Request $request): Response
    {
        $search = (string) $request->string('search');
        $status = ContractStatus::tryFrom((string) $request->string('status'));

        return Inertia::render('admin/contracts/Index', [
            'filters' => ['search' => $search, 'status' => $status->value ?? ''],
            'statuses' => array_column(ContractStatus::cases(), 'value'),
            'contracts' => Contract::with('client')
                ->when($status, fn (Builder $query) => $query->where('status', $status))
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('client', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))))
                ->latest('id')->paginate(20)->withQueryString()
                ->through(fn (Contract $contract): array => $this->row($contract)),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form(new Contract, $request->boolean('upload'));
    }

    public function edit(Contract $contract): Response
    {
        abort_unless($contract->status === ContractStatus::Draft, 404);

        return $this->form($contract);
    }

    public function store(ContractRequest $request): RedirectResponse
    {
        return $this->save($request, new Contract);
    }

    public function update(ContractRequest $request, Contract $contract): RedirectResponse
    {
        return $this->save($request, $contract);
    }

    public function show(Contract $contract): Response
    {
        $contract->load(['client', 'quotation', 'project', 'recorder', 'attachments']);

        return Inertia::render('admin/contracts/Show', [
            'contract' => [
                ...$this->row($contract),
                'body' => $contract->body,
                'quotation_id' => $contract->quotation_id,
                'quotation' => $contract->quotation?->getAttribute('code'),
                'project_id' => $contract->project_id,
                'project' => $contract->project?->getAttribute('name'),
                'cancel_reason' => $contract->cancel_reason,
                'acceptance' => $contract->status === ContractStatus::Accepted ? [
                    'name' => $contract->accepted_name,
                    'on' => $contract->accepted_on?->toDateString(),
                    'method' => $contract->accepted_method,
                    'recorded_by' => $contract->recorder?->getAttribute('name'),
                    'ip' => $contract->accepted_ip,
                ] : null,
            ],
            'files' => $contract->attachments->map(fn (Attachment $file): array => [
                'id' => $file->id,
                'name' => $file->original_name,
            ]),
            'methods' => Contract::METHODS,
            'today' => Invoice::today(),
        ]);
    }

    public function paper(Contract $contract, PaperService $paper): Response
    {
        $contract->load('client');

        return Inertia::render('admin/contracts/Print', [
            'contract' => [
                ...$this->row($contract),
                'body' => $contract->body,
                'accepted_name' => $contract->accepted_name,
                'accepted_on' => $contract->accepted_on?->toDateString(),
            ],
            'client' => $paper->client($contract->client),
            'issuer' => $paper->issuer(),
        ]);
    }

    public function send(Contract $contract): RedirectResponse
    {
        $this->contracts->send($contract);

        return $this->done();
    }

    public function accept(Request $request, Contract $contract): RedirectResponse
    {
        $data = $request->validate([
            'accepted_name' => ['required', 'string', 'max:255'],
            'accepted_on' => ['required', 'date', 'before_or_equal:'.Invoice::today()],
            'accepted_method' => ['required', Rule::in(Contract::METHODS)],
        ]);
        $this->contracts->accept($contract, [...$data, 'accepted_by' => $request->user()->id, 'accepted_ip' => $request->ip()]);

        return $this->done();
    }

    public function cancel(Request $request, Contract $contract): RedirectResponse
    {
        $reason = (string) $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
        $this->contracts->cancel($contract, $reason);

        return $this->done();
    }

    public function storeFile(Request $request, Contract $contract): RedirectResponse
    {
        $request->validate(['file' => ['required', ContractRequest::fileRule()]]);
        abort_if($contract->status === ContractStatus::Cancelled, 404);
        $this->attachments->store($contract, $request->file('file'), 'contracts');

        return $this->done();
    }

    public function downloadFile(Contract $contract, Attachment $attachment): StreamedResponse
    {
        abort_unless($contract->attachments()->whereKey($attachment->id)->exists(), 404);

        return $this->attachments->download($attachment);
    }

    public function destroyFile(Contract $contract, Attachment $attachment): RedirectResponse
    {
        abort_unless($contract->attachments()->whereKey($attachment->id)->exists(), 404);

        // What was sent or signed stays on record.
        if ($contract->status !== ContractStatus::Draft) {
            throw ValidationException::withMessages(['status' => __('messages.contracts.not_allowed')]);
        }

        $this->attachments->delete($attachment);

        return $this->done();
    }

    private function save(ContractRequest $request, Contract $contract): RedirectResponse
    {
        $data = $request->record();
        $signed = $request->validated('signed_on');

        if ($signed !== null) {
            $data = [
                ...$data,
                'status' => ContractStatus::Accepted,
                'accepted_on' => $signed,
                'accepted_name' => Client::withTrashed()->where('id', $data['client_id'])->firstOrFail()->name,
                'accepted_method' => 'signed_paper',
                'accepted_by' => $request->user()->id,
                'accepted_ip' => $request->ip(),
            ];
        }

        $contract = $this->contracts->save($contract, $data);

        if ($file = $request->file('file')) {
            $this->attachments->store($contract, $file, 'contracts');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.contracts.saved')]);

        return to_route('admin.contracts.show', $contract);
    }

    private function form(Contract $contract, bool $upload = false): Response
    {
        $current = $contract->getAttribute('client_id');

        return Inertia::render('admin/contracts/Form', [
            'upload' => $upload,
            'today' => Invoice::today(),
            'contract' => $contract->exists ? $contract->only(['id', 'client_id', 'quotation_id', 'project_id', 'title', 'body']) : null,
            'clients' => Client::withTrashed()
                ->where(fn (Builder $query) => $query->whereNull('deleted_at')->orWhere('id', $current))
                ->orderBy('name')->get(['id', 'name']),
            'quotations' => Quotation::latest('id')->get(['id', 'client_id', 'code', 'title']),
            'projects' => Project::latest('id')->get(['id', 'client_id', 'name']),
        ]);
    }

    private function done(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.contracts.updated')]);

        return back();
    }

    /** @return array<string, mixed> */
    private function row(Contract $contract): array
    {
        return [
            'id' => $contract->id,
            'code' => $contract->code,
            'title' => $contract->title,
            'client' => $contract->client?->getAttribute('name'),
            'status' => $contract->status->value,
            'issued_on' => $contract->created_at?->setTimezone((string) config('app.business_timezone'))->toDateString(),
        ];
    }
}
