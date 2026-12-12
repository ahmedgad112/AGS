<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Project;
use App\Models\User;

/** Every ability first requires that the person may see this particular project. */
class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $user->can(Permission::ProjectsViewAll->value)
            || ($user->can(Permission::ProjectsView->value) && $project->involves($user));
    }

    public function update(User $user, Project $project): bool
    {
        return $this->allows($user, $project, Permission::ProjectsUpdate);
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->allows($user, $project, Permission::ProjectsDelete);
    }

    public function financials(User $user, Project $project): bool
    {
        return $this->allows($user, $project, Permission::ProjectsFinancials);
    }

    public function manageProgress(User $user, Project $project): bool
    {
        return $this->allows($user, $project, Permission::ProjectsManageProgress);
    }

    public function manageTasks(User $user, Project $project): bool
    {
        return $this->allows($user, $project, Permission::TasksManage);
    }

    private function allows(User $user, Project $project, Permission $permission): bool
    {
        return $user->can($permission->value) && $this->view($user, $project);
    }
}
