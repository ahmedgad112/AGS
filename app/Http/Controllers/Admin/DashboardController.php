<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClientStatus;
use App\Enums\Permission;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** Business statistics arrive with the modules that own their data. */
    public function __invoke(Request $request): Response
    {
        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'users' => User::count(),
                'activeUsers' => User::where('is_active', true)->count(),
                'roles' => Role::count(),
            ],
            'projects' => $request->user()->can(Permission::ProjectsView->value) ? $this->projects($request) : null,
            'clients' => $request->user()->can(Permission::ClientsView->value) ? [
                'total' => Client::count(),
                'active' => Client::where('status', ClientStatus::Active)->count(),
            ] : null,
        ]);
    }

    /**
     * Figures for the projects this person may open.
     *
     * @return array<string, mixed>
     */
    private function projects(Request $request): array
    {
        $visible = fn () => Project::visibleTo($request->user());
        $closed = [ProjectStatus::Completed, ProjectStatus::Cancelled];

        return [
            'total' => $visible()->count(),
            'active' => $visible()->whereNotIn('status', [...$closed, ProjectStatus::New, ProjectStatus::OnHold])->count(),
            'completed' => $visible()->where('status', ProjectStatus::Completed)->count(),
            'pending' => $visible()->whereIn('status', [ProjectStatus::New, ProjectStatus::OnHold])->count(),
            'overdue' => $visible()->overdue()->count(),
            'cancelled' => $visible()->where('status', ProjectStatus::Cancelled)->count(),
            'deadlines' => $visible()->whereNotIn('status', $closed)->whereNotNull('due_on')->orderBy('due_on')->limit(5)->get()
                ->map(fn (Project $project): array => ['id' => $project->id, 'name' => $project->name, 'due_on' => $project->due_on?->format('Y-m-d')]),
        ];
    }
}
