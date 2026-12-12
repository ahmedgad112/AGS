<?php

namespace App\Http\Requests\Admin;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        if ($task instanceof Task) {
            return Gate::allows('manage', $task);
        }

        $project = Project::find($this->integer('project_id'));

        return $project !== null && Gate::allows('manageTasks', $project);
    }

    /** The project cannot be changed once a task exists. */
    public function project(): Project
    {
        $task = $this->route('task');

        return $task instanceof Task ? $task->project : Project::findOrFail($this->integer('project_id'));
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $project = $this->project();
        $task = $this->route('task');
        $self = $task instanceof Task ? $task->id : 0;
        $inProject = fn () => Rule::exists('tasks', 'id')->where('project_id', $project->id)->whereNull('deleted_at')->whereNot('id', $self);
        $team = $project->members()->pluck('users.id')->push($project->manager_id)->filter()->all();

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'start_on' => ['nullable', 'date'],
            'due_on' => ['nullable', 'date', 'after_or_equal:start_on'],
            'estimated_hours' => ['nullable', 'decimal:0,2', 'min:0', 'max:99999'],
            'progress' => ['required', 'integer', 'between:0,100'],
            'milestone_id' => ['nullable', Rule::exists('project_milestones', 'id')->where('project_id', $project->id)],
            // One level of subtasks only.
            'parent_id' => ['nullable', $inProject()->whereNull('parent_id')],
            'assignees' => ['nullable', 'array'],
            'assignees.*' => ['integer', Rule::in($team)],
            'dependencies' => ['nullable', 'array'],
            'dependencies.*' => ['integer', $inProject()],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $task = $this->route('task');

            if ($validator->errors()->isNotEmpty() || ! $task instanceof Task) {
                return;
            }

            if (app(TaskService::class)->createsCycle($task, $this->ids('dependencies'))) {
                $validator->errors()->add('dependencies', __('messages.tasks.cycle'));
            }

            if ($this->filled('parent_id') && $task->subtasks()->exists()) {
                $validator->errors()->add('parent_id', __('messages.tasks.has_subtasks'));
            }
        }];
    }

    /** @return array<int, int> */
    public function ids(string $key): array
    {
        return $this->collect($key)->map(fn (mixed $id): int => (int) $id)->values()->all();
    }

    /** @return array<string, mixed> */
    public function columns(): array
    {
        return [
            ...array_intersect_key($this->validated(), array_flip([
                'title', 'description', 'priority', 'start_on', 'due_on', 'estimated_hours', 'progress', 'milestone_id', 'parent_id',
            ])),
            'project_id' => $this->project()->id,
        ];
    }
}
