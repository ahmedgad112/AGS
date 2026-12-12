<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\Priority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TaskRequest;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\AttachmentService;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskController extends Controller
{
    private const array FILE_TYPES = ['pdf', 'doc', 'docx', 'xlsx', 'png', 'jpg', 'jpeg', 'zip'];

    /** The board shows everything at once, so it is capped. */
    private const int BOARD_LIMIT = 500;

    public function __construct(private TaskService $tasks) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = [
            'search' => (string) $request->string('search'),
            'project' => $request->integer('project') ?: '',
            'priority' => Priority::tryFrom((string) $request->string('priority'))->value ?? '',
            'mine' => $request->boolean('mine'),
        ];
        $visible = Project::visibleTo($user)->select('id');
        // Every task listed is in a visible project, so this one check settles management rights.
        $manages = $user->can(Permission::TasksManage->value);

        $tasks = Task::with(['project:id,name,code,manager_id', 'assignees:id,name'])
            ->whereIn('project_id', $visible)
            ->when($filters['project'], fn ($query, $id) => $query->where('project_id', $id))
            ->when($filters['priority'], fn ($query, $priority) => $query->where('priority', $priority))
            ->when($filters['mine'], fn ($query) => $query->whereHas('assignees', fn ($query) => $query->whereKey($user->id)))
            ->when($filters['search'] !== '', fn ($query) => $query->where('title', 'like', "%{$filters['search']}%"))
            ->orderBy('position')->orderBy('id')->limit(self::BOARD_LIMIT)->get();

        return Inertia::render('admin/tasks/Index', [
            'filters' => $filters,
            'statuses' => array_column(TaskStatus::cases(), 'value'),
            'priorities' => array_column(Priority::cases(), 'value'),
            'projects' => Project::visibleTo($user)->orderBy('name')->get(['id', 'name']),
            'canCreate' => $manages && Project::visibleTo($user)->exists(),
            'tasks' => $tasks->map(fn (Task $task): array => [
                ...$this->summary($task),
                'project' => $task->project->getAttribute('name'),
                'movable' => $manages || $task->assignees->contains('id', $user->id),
            ]),
        ]);
    }

    public function create(Request $request): Response
    {
        $project = Project::find($request->integer('project'));

        if ($project) {
            Gate::authorize('manageTasks', $project);
        }

        return $this->form($request->user(), $project);
    }

    public function store(TaskRequest $request): RedirectResponse
    {
        return $this->save($request, new Task);
    }

    public function show(Request $request, Task $task): Response
    {
        Gate::authorize('view', $task);
        // An archived project takes its tasks out of reach.
        abort_unless($task->project()->exists(), 404);
        $task->load(['project', 'milestone', 'parent', 'assignees:id,name', 'dependencies', 'subtasks', 'attachments']);

        return Inertia::render('admin/tasks/Show', [
            'task' => [
                ...$this->summary($task),
                'description' => $task->getAttribute('description'),
                'project' => ['id' => $task->project_id, 'name' => $task->project->name],
                'milestone' => $task->milestone?->getAttribute('title'),
                'parent' => $task->parent ? ['id' => $task->parent_id, 'title' => $task->parent->getAttribute('title')] : null,
                'start_on' => $task->getAttribute('start_on')?->format('Y-m-d'),
                'estimated_hours' => $task->estimated_hours,
                'actual_hours' => number_format((float) $task->timeEntries()->sum('hours'), 2, '.', ''),
                'dependencies' => $task->dependencies->map(fn (Task $other): array => $this->summary($other))->all(),
                'subtasks' => $task->subtasks->map(fn (Task $other): array => $this->summary($other))->all(),
            ],
            'statuses' => array_column(TaskStatus::cases(), 'value'),
            'abilities' => ['manage' => $request->user()->can('manage', $task), 'work' => $request->user()->can('work', $task)],
            'comments' => $task->comments()->with('user:id,name')->oldest('id')->get()->map(fn (TaskComment $comment): array => [
                'id' => $comment->id,
                'body' => $comment->body,
                'user' => $comment->user?->getAttribute('name'),
                'can_delete' => $request->user()->can('manage', $task) || $comment->getAttribute('user_id') === $request->user()->id,
                'created_at' => $comment->created_at->toIso8601String(),
            ]),
            'entries' => $task->timeEntries()->with('user:id,name')->latest('worked_on')->get()->map(fn (TimeEntry $entry): array => [
                'id' => $entry->id,
                'hours' => $entry->hours,
                'worked_on' => $entry->worked_on->format('Y-m-d'),
                'note' => $entry->note,
                'user' => $entry->user?->getAttribute('name'),
                'can_delete' => $request->user()->can('manage', $task) || $entry->getAttribute('user_id') === $request->user()->id,
            ]),
            'files' => $task->attachments->map(fn (Attachment $file): array => ['id' => $file->id, 'name' => $file->original_name]),
        ]);
    }

    public function edit(Request $request, Task $task): Response
    {
        Gate::authorize('manage', $task);

        return $this->form($request->user(), $task->project, $task);
    }

    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        return $this->save($request, $task);
    }

    public function destroy(Task $task): RedirectResponse
    {
        Gate::authorize('manage', $task);
        $this->tasks->delete($task);
        $this->toast('deleted');

        return to_route('admin.tasks.index', ['project' => $task->project_id]);
    }

    public function move(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('work', $task);
        $data = $request->validate([
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'position' => ['nullable', 'integer', 'between:0,1000000'],
        ]);

        $this->tasks->move($task, TaskStatus::from($data['status']), isset($data['position']) ? (int) $data['position'] : null);

        return back();
    }

    public function comment(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('view', $task);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $task->comments()->create([...$data, 'user_id' => $request->user()->id]);

        return back();
    }

    public function logTime(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('work', $task);
        $data = $request->validate([
            'hours' => ['required', 'decimal:0,2', 'gt:0', 'max:24'],
            'worked_on' => ['required', 'date', 'before_or_equal:'.today(config('app.business_timezone'))->toDateString()],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $task->timeEntries()->create([...$data, 'user_id' => $request->user()->id]);
        $this->toast('saved');

        return back();
    }

    public function storeFile(Request $request, Task $task, AttachmentService $attachments): RedirectResponse
    {
        Gate::authorize('work', $task);
        $request->validate(['file' => ['required', File::types(self::FILE_TYPES)->max('20mb'), 'extensions:'.implode(',', self::FILE_TYPES)]]);
        $attachments->store($task, $request->file('file'), 'tasks');
        $this->toast('saved');

        return back();
    }

    public function downloadFile(Task $task, Attachment $attachment, AttachmentService $attachments): StreamedResponse
    {
        Gate::authorize('view', $task);
        abort_unless($task->attachments()->whereKey($attachment->id)->exists(), 404);

        return $attachments->download($attachment);
    }

    private function save(TaskRequest $request, Task $task): RedirectResponse
    {
        $task = $this->tasks->save(
            $task,
            $request->columns(),
            TaskStatus::from($request->string('status')->toString()),
            $request->ids('assignees'),
            $request->ids('dependencies'),
            $request->user(),
        );
        $this->toast('saved');

        return to_route('admin.tasks.show', $task);
    }

    private function form(User $user, ?Project $project, ?Task $task = null): Response
    {
        $others = $project ? $project->tasks()->when($task, fn ($query) => $query->whereKeyNot($task->id))->orderBy('title')->get() : collect();

        return Inertia::render('admin/tasks/Form', [
            'task' => $task ? [
                ...$task->only(['id', 'title', 'description', 'milestone_id', 'parent_id', 'estimated_hours', 'progress']),
                'status' => $task->status->value,
                'priority' => $task->priority->value,
                'start_on' => $task->getAttribute('start_on')?->format('Y-m-d'),
                'due_on' => $task->due_on?->format('Y-m-d'),
                'assignees' => $task->assignees()->pluck('users.id'),
                'dependencies' => $task->dependencies()->pluck('tasks.id'),
            ] : null,
            'projectId' => $project?->id,
            'projects' => Project::visibleTo($user)->orderBy('name')->get()
                ->filter(fn (Project $item): bool => $user->can('manageTasks', $item))
                ->map(fn (Project $item): array => ['id' => $item->id, 'name' => $item->name])->values(),
            'statuses' => array_column(TaskStatus::cases(), 'value'),
            'priorities' => array_column(Priority::cases(), 'value'),
            'milestones' => $project ? $project->milestones()->get(['id', 'title'])->map(fn (ProjectMilestone $item): array => ['id' => $item->id, 'title' => $item->title]) : [],
            'team' => $project ? User::whereKey($project->members()->pluck('users.id')->push($project->manager_id)->filter())->orderBy('name')->get(['id', 'name']) : [],
            'siblings' => $others->map(fn (Task $item): array => ['id' => $item->id, 'title' => $item->title, 'top' => $item->parent_id === null])->values(),
        ]);
    }

    /** @return array<string, mixed> */
    private function summary(Task $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'status' => $task->status->value,
            'priority' => $task->priority->value,
            'progress' => $task->progress,
            'position' => $task->position,
            'due_on' => $task->due_on?->format('Y-m-d'),
            'assignees' => $task->relationLoaded('assignees') ? $task->assignees->pluck('name')->all() : [],
        ];
    }

    private function toast(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("messages.tasks.{$message}")]);
    }

    public function destroyFile(Task $task, Attachment $attachment, AttachmentService $attachments): RedirectResponse
    {
        Gate::authorize('work', $task);
        abort_unless($task->attachments()->whereKey($attachment->id)->exists(), 404);
        $attachments->delete($attachment);
        $this->toast('saved');

        return back();
    }

    public function destroyTime(Request $request, Task $task, TimeEntry $entry): RedirectResponse
    {
        Gate::authorize('view', $task);
        abort_unless($task->timeEntries()->whereKey($entry->id)->exists(), 404);
        abort_unless($request->user()->can('manage', $task) || $entry->getAttribute('user_id') === $request->user()->id, 403);
        $entry->delete();
        $this->toast('saved');

        return back();
    }

    public function destroyComment(Request $request, Task $task, TaskComment $comment): RedirectResponse
    {
        Gate::authorize('view', $task);
        abort_unless($task->comments()->whereKey($comment->id)->exists(), 404);
        abort_unless($request->user()->can('manage', $task) || $comment->getAttribute('user_id') === $request->user()->id, 403);
        $comment->delete();
        $this->toast('saved');

        return back();
    }
}
