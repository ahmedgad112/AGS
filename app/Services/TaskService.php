<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\AuditLog;
use App\Models\Task;
use App\Models\User;
use App\Notifications\Assigned;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function __construct(private ProjectService $projects) {}

    /**
     * @param  array<string, mixed>  $data  Task columns, without the status.
     * @param  array<int, int>  $assignees
     * @param  array<int, int>  $dependencies
     */
    public function save(Task $task, array $data, TaskStatus $status, array $assignees, array $dependencies, User $actor): Task
    {
        $added = DB::transaction(function () use ($task, $data, $status, $assignees, $dependencies): array {
            $isNew = ! $task->exists;
            $task->fill($data);

            if ($isNew) {
                $task->setAttribute('status', TaskStatus::Todo);
                $task->setAttribute('position', (int) Task::where('project_id', $task->project_id)->max('position') + 1);
            }

            $task->save();
            $changes = $task->assignees()->sync($assignees);
            $added = $changes['attached'];

            if ($added !== [] || $changes['detached'] !== []) {
                AuditLog::record($task, 'assignees_changed', ['removed' => array_values($changes['detached'])], ['added' => array_values($added)]);
            }
            $task->dependencies()->sync($dependencies);
            $this->setStatus($task, $status);

            return $added;
        });

        $this->projects->recalculate($task->project);
        Notification::send(
            User::whereKey($added)->whereKeyNot($actor->id)->get(),
            new Assigned('task', $task->title, route('admin.tasks.show', $task)),
        );

        return $task;
    }

    public function move(Task $task, TaskStatus $status, ?int $position): void
    {
        DB::transaction(function () use ($task, $status, $position): void {
            $this->setStatus($task, $status);

            if ($position !== null) {
                $task->update(['position' => $position]);
            }
        });

        $this->projects->recalculate($task->project);
    }

    public function delete(Task $task): void
    {
        DB::transaction(function () use ($task): void {
            $task->subtasks->each->delete();
            $task->delete();
        });

        $this->projects->recalculate($task->project);
    }

    /**
     * Whether making $task depend on these would lead back to itself.
     *
     * @param  array<int, int>  $dependencies
     */
    public function createsCycle(Task $task, array $dependencies): bool
    {
        $links = DB::table('task_dependencies')
            ->join('tasks', 'tasks.id', '=', 'task_dependencies.task_id')
            ->where('tasks.project_id', $task->project_id)
            ->get(['task_id', 'depends_on_id'])
            ->groupBy('task_id');

        $queue = $dependencies;
        $seen = [];

        while ($queue !== []) {
            $current = (int) array_pop($queue);

            if ($current === $task->id) {
                return true;
            }

            if (isset($seen[$current])) {
                continue;
            }

            $seen[$current] = true;

            foreach ($links->get($current, collect()) as $link) {
                $queue[] = (int) $link->depends_on_id;
            }
        }

        return false;
    }

    private function setStatus(Task $task, TaskStatus $status): void
    {
        if ($status === TaskStatus::Completed && $task->status !== TaskStatus::Completed) {
            if ($task->dependencies()->where('status', '!=', TaskStatus::Completed)->exists()) {
                throw ValidationException::withMessages(['status' => __('messages.tasks.waiting_on_dependencies')]);
            }

            $task->setAttribute('progress', 100);
        }

        $task->setAttribute('status', $status);
        $task->save();
    }
}
