<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\AuditLog;
use App\Models\PortfolioProject;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\Task;
use App\Models\User;
use App\Notifications\Assigned;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class ProjectService
{
    /**
     * @param  array<string, mixed>  $data  Project columns, without the status.
     * @param  array<int, int>  $members
     * @param  array<int, int>  $technologies
     */
    public function save(Project $project, array $data, ProjectStatus $status, ?string $note, array $members, array $technologies, User $actor): Project
    {
        $added = DB::transaction(function () use ($project, $data, $status, $note, $members, $technologies, $actor): array {
            $previousManager = $project->manager_id;
            $isNew = ! $project->exists;
            $project->fill($data);

            if ($isNew) {
                $project->setAttribute('status', $status);
            }

            $project->save();

            if ($isNew) {
                $project->update(['code' => sprintf('PRJ-%05d', $project->id)]);
                $this->recordStatus($project, null, $status, $note, $actor);
            } else {
                $this->changeStatus($project, $status, $note, $actor);
            }

            $memberChanges = $project->members()->sync($members);
            $added = $memberChanges['attached'];
            $technologyChanges = $project->technologies()->sync($technologies);

            if ($added !== [] || $memberChanges['detached'] !== []) {
                AuditLog::record($project, 'members_changed', ['removed' => array_values($memberChanges['detached'])], ['added' => array_values($added)]);
            }

            if ($technologyChanges['attached'] !== [] || $technologyChanges['detached'] !== []) {
                AuditLog::record($project, 'technologies_changed', ['removed' => array_values($technologyChanges['detached'])], ['added' => array_values($technologyChanges['attached'])]);
            }

            if ($project->manager_id && $project->manager_id !== $previousManager) {
                $added[] = $project->manager_id;
            }

            return $added;
        });

        $recipients = User::whereKey($added)->whereKeyNot($actor->id)->get();
        Notification::send($recipients, new Assigned('project', $project->name, route('admin.projects.show', $project)));

        return $project;
    }

    public function changeStatus(Project $project, ProjectStatus $status, ?string $note, User $actor): void
    {
        $previous = $project->status;

        if ($previous === $status) {
            return;
        }

        $project->setAttribute('status', $status);

        if ($status === ProjectStatus::Completed && $project->delivered_on === null) {
            $project->setAttribute('delivered_on', today(config('app.business_timezone')));
        }

        $project->save();
        $this->recordStatus($project, $previous, $status, $note, $actor);
    }

    public function overrideProgress(Project $project, ?int $value, string $reason): void
    {
        $before = $project->progress_override;
        $project->update(['progress_override' => $value]);

        AuditLog::record($project, 'progress_override', ['progress_override' => $before], ['progress_override' => $value, 'reason' => $reason]);
        $this->recalculate($project);
    }

    /** The only place project progress is calculated. */
    public function recalculate(Project $project): void
    {
        $project->refresh();
        $progress = $project->progress_override ?? $this->calculate($project);

        if ($progress !== $project->progress) {
            $project->forceFill(['progress' => $progress])->saveQuietly();
        }
    }

    /** Create an unpublished portfolio entry. Only the fields named here ever leave the project. */
    public function publishDraft(Project $project): PortfolioProject
    {
        $existing = PortfolioProject::withTrashed()->where('project_id', $project->id)->first();

        if ($existing) {
            return $existing;
        }

        $entry = PortfolioProject::create([
            'project_id' => $project->id,
            'slug' => Str::slug($project->name).'-'.$project->id,
            'title_en' => $project->name,
            'title_ar' => $project->name,
            'summary_en' => $project->getAttribute('client_notes'),
            'project_category_id' => $project->getAttribute('project_category_id'),
            'live_url' => $project->getAttribute('live_url'),
            'completed_on' => $project->delivered_on,
            'is_published' => false,
        ]);
        $entry->technologies()->sync($project->technologies()->pluck('technologies.id'));

        return $entry;
    }

    private function calculate(Project $project): int
    {
        $milestones = $project->milestones()->with('tasks')->get();

        if ($milestones->isNotEmpty()) {
            $weight = $milestones->sum('weight');

            return $weight === 0 ? 0 : (int) round($milestones->sum(
                fn (ProjectMilestone $milestone): int => $milestone->weight * $this->milestoneProgress($milestone),
            ) / $weight);
        }

        return $this->average($project->tasks()->whereNull('parent_id')->with('subtasks')->get());
    }

    public function milestoneProgress(ProjectMilestone $milestone): int
    {
        $tasks = $milestone->tasks->whereNull('parent_id');

        return $tasks->isEmpty() ? $milestone->progress : $this->average($tasks);
    }

    /** @param  Collection<int, Task>  $tasks */
    private function average(Collection $tasks): int
    {
        return (int) round($tasks->avg(fn (Task $task): int => $this->taskProgress($task)) ?? 0);
    }

    private function taskProgress(Task $task): int
    {
        if ($task->status === TaskStatus::Completed) {
            return 100;
        }

        return $task->subtasks->isEmpty()
            ? $task->progress
            : (int) round($task->subtasks->avg(fn (Task $subtask): int => $subtask->status === TaskStatus::Completed ? 100 : $subtask->progress));
    }

    private function recordStatus(Project $project, ?ProjectStatus $from, ProjectStatus $to, ?string $note, User $actor): void
    {
        $project->statusHistory()->create(['from_status' => $from, 'to_status' => $to, 'note' => $note, 'user_id' => $actor->id]);
    }
}
