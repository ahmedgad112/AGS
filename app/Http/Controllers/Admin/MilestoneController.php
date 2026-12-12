<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Rules\StaffAccount;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class MilestoneController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function store(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);
        $project->milestones()->create($this->data($request));

        return $this->done($project);
    }

    public function update(Request $request, Project $project, ProjectMilestone $milestone): RedirectResponse
    {
        Gate::authorize('update', $project);
        abort_unless($milestone->project_id === $project->id, 404);
        $milestone->update($this->data($request));

        return $this->done($project);
    }

    public function destroy(Project $project, ProjectMilestone $milestone): RedirectResponse
    {
        Gate::authorize('update', $project);
        abort_unless($milestone->project_id === $project->id, 404);
        $milestone->delete();

        return $this->done($project);
    }

    /** @return array<string, mixed> */
    private function data(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'start_on' => ['nullable', 'date'],
            'due_on' => ['nullable', 'date', 'after_or_equal:start_on'],
            'weight' => ['required', 'integer', 'between:0,1000'],
            'progress' => ['required', 'integer', 'between:0,100'],
            'responsible_id' => ['nullable', new StaffAccount],
            'client_visible' => ['sometimes', 'boolean'],
        ]);
    }

    private function done(Project $project): RedirectResponse
    {
        $this->projects->recalculate($project);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.projects.saved')]);

        return back();
    }
}
