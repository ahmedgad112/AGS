<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectRequest;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\PartnerPayout;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\ProjectMilestone;
use App\Models\ProjectStatusHistory;
use App\Models\ProjectUpdate;
use App\Models\Task;
use App\Models\Technology;
use App\Models\User;
use App\Services\AttachmentService;
use App\Services\FinanceService;
use App\Services\ProjectService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\File;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectController extends Controller
{
    private const array FILE_TYPES = ['pdf', 'doc', 'docx', 'xlsx', 'png', 'jpg', 'jpeg', 'zip'];

    public function __construct(private ProjectService $projects) {}

    public function index(Request $request): Response
    {
        $search = (string) $request->string('search');
        $status = ProjectStatus::tryFrom((string) $request->string('status'));
        $overdue = $request->boolean('overdue');
        $archived = $request->boolean('archived');

        $source = (string) $request->string('source');

        if ($archived) {
            Gate::authorize(Permission::ProjectsDelete->value);
        }

        return Inertia::render('admin/projects/Index', [
            'filters' => ['search' => $search, 'status' => $status->value ?? '', 'overdue' => $overdue, 'archived' => $archived, 'source' => $source],
            'partners' => Partner::withTrashed()->orderBy('name')->get(['id', 'name']),
            'statuses' => array_column(ProjectStatus::cases(), 'value'),
            'projects' => Project::visibleTo($request->user())->with(['client', 'manager:id,name', 'partner'])
                ->when($archived, fn ($query) => $query->onlyTrashed())
                ->when($status, fn ($query) => $query->where('status', $status))
                ->when($overdue, fn ($query) => $query->overdue())
                ->when($source === 'mine', fn ($query) => $query->whereNull('partner_id'))
                ->when(ctype_digit($source), fn ($query) => $query->where('partner_id', (int) $source))
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('company', 'like', "%{$search}%"))))
                ->latest('id')->paginate(20)->withQueryString()
                ->through(fn (Project $project): array => [
                    'id' => $project->id,
                    'code' => $project->code,
                    'name' => $project->name,
                    'client' => $project->client?->getAttribute('name'),
                    'manager' => $project->manager?->name,
                    'partner' => $project->partner?->getAttribute('name'),
                    'status' => $project->status->value,
                    'priority' => $project->priority->value,
                    'progress' => $project->progress,
                    'due_on' => $project->due_on?->format('Y-m-d'),
                ]),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form($request);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        return $this->save($request, new Project);
    }

    public function edit(Request $request, Project $project): Response
    {
        Gate::authorize('update', $project);

        return $this->form($request, $project);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        return $this->save($request, $project);
    }

    public function show(Request $request, Project $project): Response
    {
        Gate::authorize('view', $project);
        $user = $request->user();
        $project->load(['client', 'manager:id,name', 'members:id,name', 'technologies:id,name', 'category', 'attachments']);

        return Inertia::render('admin/projects/Show', [
            'project' => [
                ...$this->details($project, $user->can('financials', $project)),
                'client' => $project->client?->getAttribute('name'),
                'partner' => $project->partner?->getAttribute('name'),
                'category' => $project->category?->translated('name'),
                'manager' => $project->manager?->name,
                'member_names' => $project->members->pluck('name'),
                'technology_names' => $project->technologies->pluck('name'),
                'progress' => $project->progress,
            ],
            'abilities' => [
                'update' => $user->can('update', $project),
                'delete' => $user->can('delete', $project),
                'progress' => $user->can('manageProgress', $project),
                'tasks' => $user->can('manageTasks', $project),
                'publish' => $user->can(Permission::ContentCreate->value),
            ],
            'money' => $user->can(Permission::InvoicesView->value) ? $this->money($project, $user) : null,
            // Profit reveals the company share, so it needs the financial permission as well.
            'profit' => $user->can(Permission::ExpensesView->value) && $user->can('financials', $project)
                ? app(FinanceService::class)->profit($project) : null,
            'milestones' => $project->milestones()->with(['responsible:id,name', 'tasks.subtasks'])->orderBy('due_on')->get()
                ->map(fn (ProjectMilestone $milestone): array => [
                    'id' => $milestone->id,
                    'title' => $milestone->title,
                    'description' => $milestone->getAttribute('description'),
                    'due_on' => $milestone->due_on?->format('Y-m-d'),
                    'weight' => $milestone->weight,
                    'progress' => $this->projects->milestoneProgress($milestone),
                    'has_tasks' => $milestone->tasks->isNotEmpty(),
                    'responsible_id' => $milestone->getAttribute('responsible_id'),
                    'responsible' => $milestone->responsible?->getAttribute('name'),
                    'client_visible' => $milestone->client_visible,
                ]),
            'tasks' => $project->tasks()->with('assignees:id,name')->orderBy('status')->orderBy('position')->get()
                ->map(fn (Task $task): array => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'status' => $task->status->value,
                    'priority' => $task->priority->value,
                    'due_on' => $task->due_on?->format('Y-m-d'),
                    'assignees' => $task->assignees->pluck('name'),
                ]),
            'team' => $project->members->map(fn (User $member): array => ['id' => $member->id, 'name' => $member->name]),
            'updates' => $project->updates()->with('user:id,name')->latest('id')->get()
                ->map(fn (ProjectUpdate $update): array => [
                    'id' => $update->id,
                    'title' => $update->title,
                    'body' => $update->body,
                    'client_visible' => $update->client_visible,
                    'user' => $update->user?->getAttribute('name'),
                    'created_at' => $update->created_at->toIso8601String(),
                ]),
            'history' => $project->statusHistory()->with('user:id,name')->latest('id')->get()
                ->map(fn (ProjectStatusHistory $entry): array => [
                    'id' => $entry->id,
                    'from' => $entry->from_status?->value,
                    'to' => $entry->to_status->value,
                    'note' => $entry->note,
                    'user' => $entry->user?->getAttribute('name'),
                    'created_at' => $entry->created_at->toIso8601String(),
                ]),
            'files' => $project->attachments->map(fn (Attachment $file): array => [
                'id' => $file->id,
                'name' => $file->original_name,
                'client_visible' => (bool) $file->getAttribute('client_visible'),
            ]),
            'activity' => AuditLog::with('user:id,name')
                ->where('auditable_type', $project->getMorphClass())->where('auditable_id', $project->id)
                ->latest('id')->limit(30)->get()
                ->map(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'event' => $log->event,
                    'user' => $log->user?->name,
                    'created_at' => $log->created_at->toIso8601String(),
                ]),
        ]);
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);
        $project->delete();
        $this->toast('archived');

        return to_route('admin.projects.index');
    }

    public function progress(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('manageProgress', $project);
        $data = $request->validate([
            'progress_override' => ['present', 'nullable', 'integer', 'between:0,100'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $value = $data['progress_override'];
        $this->projects->overrideProgress($project, $value === null ? null : (int) $value, $data['reason']);
        $this->toast('saved');

        return back();
    }

    public function storeUpdate(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $project->updates()->create([...$request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'client_visible' => ['required', 'boolean'],
        ]), 'user_id' => $request->user()->id]);
        $this->toast('saved');

        return back();
    }

    public function storeFile(Request $request, Project $project, AttachmentService $attachments): RedirectResponse
    {
        Gate::authorize('update', $project);
        $request->validate([
            'file' => ['required', File::types(self::FILE_TYPES)->max('20mb'), 'extensions:'.implode(',', self::FILE_TYPES)],
            'client_visible' => ['sometimes', 'boolean'],
        ]);

        $attachment = $attachments->store($project, $request->file('file'), 'projects');
        $attachment->update(['client_visible' => $request->boolean('client_visible')]);
        $this->toast('saved');

        return back();
    }

    public function downloadFile(Project $project, Attachment $attachment, AttachmentService $attachments): StreamedResponse
    {
        Gate::authorize('view', $project);
        abort_unless($project->attachments()->whereKey($attachment->id)->exists(), 404);

        return $attachments->download($attachment);
    }

    public function publish(Project $project): RedirectResponse
    {
        Gate::authorize('view', $project);
        Gate::authorize(Permission::ContentCreate->value);

        $entry = $this->projects->publishDraft($project);
        $this->toast('portfolio_draft');

        return to_route('admin.content.edit', ['portfolio', $entry->getKey()]);
    }

    private function save(ProjectRequest $request, Project $project): RedirectResponse
    {
        $project = $this->projects->save(
            $project,
            $request->columns(),
            ProjectStatus::from($request->string('status')->toString()),
            $request->validated('status_note'),
            $request->collect('members')->map(fn (mixed $id): int => (int) $id)->all(),
            $request->collect('technologies')->map(fn (mixed $id): int => (int) $id)->all(),
            $request->user(),
        );
        $this->projects->recalculate($project);
        $this->toast('saved');

        return to_route('admin.projects.show', $project);
    }

    private function form(Request $request, ?Project $project = null): Response
    {
        $financial = $project
            ? $request->user()->can('financials', $project)
            : $request->user()->can(Permission::ProjectsFinancials->value);

        return Inertia::render('admin/projects/Form', [
            'project' => $project ? [
                ...$this->details($project, $financial),
                'members' => $project->members()->pluck('users.id'),
                'technologies' => $project->technologies()->pluck('technologies.id'),
            ] : null,
            'financial' => $financial || $project === null,
            'canSeeCost' => $financial,
            'defaultCurrency' => app(SettingsService::class)->get('default_currency', 'EGP'),
            'options' => [
                'statuses' => array_column(ProjectStatus::cases(), 'value'),
                'priorities' => array_column(Priority::cases(), 'value'),
                'partners' => $this->partnerOptions($project, $financial),
                'clients' => Client::orderBy('name')->get()->map(fn (Client $client): array => [
                    'id' => $client->id,
                    'name' => $client->company ? "{$client->name} — {$client->company}" : $client->name,
                ]),
                'staff' => $this->staff(),
                'categories' => ProjectCategory::orderBy('sort_order')->get()->map(fn (ProjectCategory $category): array => [
                    'id' => $category->getKey(), 'name' => $category->translated('name'),
                ]),
                'technologies' => Technology::orderBy('sort_order')->get(['id', 'name']),
            ],
        ]);
    }

    /**
     * Invoices for this project, and the referring company's share for those who see commissions.
     *
     * @return array<string, mixed>
     */
    private function money(Project $project, User $user): array
    {
        $project->load(['invoices', 'payouts']);
        $share = $user->can('financials', $project) ? app(FinanceService::class)->share($project) : null;

        return [
            'invoices' => $project->invoices->sortByDesc('id')->values()->map(fn (Invoice $invoice): array => [
                'id' => $invoice->id,
                'code' => $invoice->code,
                'amount' => $invoice->amount,
                'paid' => $invoice->paid_total,
                'remaining' => $invoice->remaining(),
                'currency' => $invoice->currency,
                'status' => $invoice->status(),
            ]),
            'share' => $share,
            'unbilled' => app(FinanceService::class)->unbilled($project),
            'today' => Invoice::today(),
            'payouts' => $share === null ? [] : $project->payouts->sortByDesc('id')->values()
                ->map(fn (PartnerPayout $payout): array => [
                    'id' => $payout->id,
                    'amount' => $payout->amount,
                    'paid_on' => $payout->paid_on->toDateString(),
                    'method' => $payout->method->value,
                    'note' => $payout->note,
                    'voided' => $payout->voided_at !== null,
                ]),
        ];
    }

    /**
     * Companies that can be chosen: the active ones, plus the project's own if it was archived.
     *
     * @return list<array<string, mixed>>
     */
    private function partnerOptions(?Project $project, bool $financial): array
    {
        return array_values(Partner::withTrashed()
            ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $project?->partner_id))
            ->orderBy('name')->get()
            ->map(fn (Partner $partner): array => [
                'id' => $partner->id,
                'name' => $partner->name,
                ...($financial ? ['percent' => $partner->default_commission_percent] : []),
            ])->all());
    }

    /**
     * Everyone who can be put on a project. Super Admins hold no stored permissions, so they are
     * added by role.
     *
     * @return list<array{id: int, name: string}>
     */
    private function staff(): array
    {
        return array_values(User::permission(Permission::AdminAccess->value)->where('is_active', true)->get()
            ->merge(User::role(RoleName::SuperAdmin->value)->where('is_active', true)->get())
            ->unique('id')->sortBy('name')
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name])->all());
    }

    /** @return array<string, mixed> */
    private function details(Project $project, bool $financial): array
    {
        $details = [
            ...$project->only([
                'id', 'code', 'name', 'client_id', 'partner_id', 'project_category_id', 'manager_id', 'description', 'requirements',
                'live_url', 'staging_url', 'repository_url', 'internal_notes', 'client_notes', 'progress_override',
                'contract_value', 'currency',
            ]),
            'status' => $project->status->value,
            'priority' => $project->priority->value,
            'start_on' => $project->start_on?->format('Y-m-d'),
            'due_on' => $project->due_on?->format('Y-m-d'),
            'delivered_on' => $project->delivered_on?->format('Y-m-d'),
        ];

        if ($financial) {
            $details['internal_cost'] = $project->internal_cost;
            $details['partner_commission_percent'] = $project->partner_commission_percent;
            $details['commission_amount'] = $project->commissionAmount();
            $details['net_amount'] = $project->netAmount();
        }

        return $details;
    }

    private function toast(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("messages.projects.{$message}")]);
    }

    public function restore(int $project): RedirectResponse
    {
        $project = Project::onlyTrashed()->findOrFail($project);
        Gate::authorize('delete', $project);
        $project->restore();
        $this->toast('restored');

        return to_route('admin.projects.show', $project);
    }

    public function destroyFile(Project $project, Attachment $attachment, AttachmentService $attachments): RedirectResponse
    {
        Gate::authorize('update', $project);
        abort_unless($project->attachments()->whereKey($attachment->id)->exists(), 404);
        $attachments->delete($attachment);
        $this->toast('saved');

        return back();
    }

    public function updateUpdate(Request $request, Project $project, ProjectUpdate $update): RedirectResponse
    {
        Gate::authorize('update', $project);
        abort_unless($project->updates()->whereKey($update->id)->exists(), 404);
        $update->update($request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'client_visible' => ['required', 'boolean'],
        ]));
        $this->toast('saved');

        return back();
    }

    public function destroyUpdate(Project $project, ProjectUpdate $update): RedirectResponse
    {
        Gate::authorize('update', $project);
        abort_unless($project->updates()->whereKey($update->id)->exists(), 404);
        $update->delete();
        $this->toast('saved');

        return back();
    }
}
