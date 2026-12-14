<?php

namespace App\Http\Controllers\Admin;

use App\Content\ContractBody;
use App\Content\ContractTemplates;
use App\Enums\ContractParty;
use App\Enums\ContractStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContractRequest;
use App\Models\Attachment;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Quotation;
use App\Services\AttachmentService;
use App\Services\ContractService;
use App\Services\PaperService;
use App\Services\SettingsService;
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
            'contracts' => Contract::visibleTo($request->user())->with(['client', 'employee.user', 'partner'])
                ->when($status, fn (Builder $query) => $query->where('status', $status))
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('party_name', 'like', "%{$search}%")
                    ->orWhereHas('client', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('partner', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('employee.user', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))))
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
        $this->guard($contract);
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
        $this->guard($contract);
        $contract->load(['client', 'employee.user', 'partner', 'quotation', 'project', 'recorder', 'attachments']);

        return Inertia::render('admin/contracts/Show', [
            'contract' => [
                ...$this->row($contract),
                'body' => ContractBody::html($contract->body),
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
                'preview' => $this->attachments->previewKind($file),
            ]),
            'methods' => Contract::METHODS,
            'today' => Invoice::today(),
        ]);
    }

    public function paper(Contract $contract, PaperService $paper): Response
    {
        $this->guard($contract);
        $contract->load(['client', 'employee.user', 'partner']);

        return Inertia::render('admin/contracts/Print', [
            'contract' => [
                ...$this->row($contract),
                'body' => ContractBody::html($contract->body),
                'accepted_name' => $contract->accepted_name,
                'accepted_on' => $contract->accepted_on?->toDateString(),
            ],
            'client' => $paper->party($contract),
            'issuer' => $paper->issuer(),
        ]);
    }

    public function send(Contract $contract): RedirectResponse
    {
        $this->guard($contract);
        $this->contracts->send($contract);

        return $this->done();
    }

    public function accept(Request $request, Contract $contract): RedirectResponse
    {
        $this->guard($contract);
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
        $this->guard($contract);
        $reason = (string) $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
        $this->contracts->cancel($contract, $reason);

        return $this->done();
    }

    public function storeFile(Request $request, Contract $contract): RedirectResponse
    {
        $this->guard($contract);
        $request->validate(['file' => ['required', ContractRequest::fileRule()]]);
        abort_if($contract->status === ContractStatus::Cancelled, 404);
        $this->attachments->store($contract, $request->file('file'), 'contracts');

        return $this->done();
    }

    public function downloadFile(Contract $contract, Attachment $attachment): StreamedResponse
    {
        $this->guard($contract);
        abort_unless($contract->attachments()->whereKey($attachment->id)->exists(), 404);

        return $this->attachments->download($attachment);
    }

    public function previewFile(Contract $contract, Attachment $attachment): StreamedResponse
    {
        $this->guard($contract);
        abort_unless($contract->attachments()->whereKey($attachment->id)->exists(), 404);

        return $this->attachments->preview($attachment);
    }

    public function destroyFile(Contract $contract, Attachment $attachment): RedirectResponse
    {
        $this->guard($contract);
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
                'accepted_name' => (new Contract($data))->partyName(),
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
        $user = request()->user();
        $current = $contract->getAttribute('client_id');
        $parties = array_values(array_filter(ContractParty::cases(), fn (ContractParty $party): bool => Contract::allows($user, $party)));
        $may = fn (ContractParty $party): bool => in_array($party, $parties, true);

        return Inertia::render('admin/contracts/Form', [
            'upload' => $upload,
            'templates' => array_values(array_filter(ContractTemplates::all(), fn (array $template): bool => $may(ContractParty::from($template['party'])))),
            'companyName' => app(SettingsService::class)->get('company_name_ar') ?? config('app.name'),
            'today' => Invoice::today(),
            'contract' => $contract->exists ? [
                ...$contract->only(['id', 'client_id', 'employee_id', 'partner_id', 'party_name', 'quotation_id', 'project_id', 'title']),
                'party_type' => $contract->party_type->value,
                'body' => ContractBody::html($contract->body),
            ] : null,
            'parties' => array_column($parties, 'value'),
            'clients' => Client::withTrashed()
                ->where(fn (Builder $query) => $query->whereNull('deleted_at')->orWhere('id', $current))
                ->orderBy('name')->get(['id', 'name']),
            'employees' => $may(ContractParty::Employee)
                ? Employee::with('user:id,name')->get()->map(fn (Employee $employee): array => ['id' => $employee->id, 'name' => $employee->user->name])
                : [],
            'partners' => $may(ContractParty::Partner) ? Partner::orderBy('name')->get(['id', 'name']) : [],
            'quotations' => Quotation::latest('id')->get(['id', 'client_id', 'code', 'title']),
            'projects' => Project::latest('id')->get(['id', 'client_id', 'name']),
        ]);
    }

    private function guard(Contract $contract): void
    {
        abort_unless(Contract::allows(request()->user(), $contract->party_type), 403);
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
            'client' => $contract->partyName(),
            'party_type' => $contract->party_type->value,
            'status' => $contract->status->value,
            'issued_on' => $contract->created_at?->setTimezone((string) config('app.business_timezone'))->toDateString(),
        ];
    }
}
