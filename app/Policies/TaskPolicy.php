<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        return $user->can('view', $task->project);
    }

    /** Create, edit and delete. */
    public function manage(User $user, Task $task): bool
    {
        return $user->can('manageTasks', $task->project);
    }

    /** Move it along and log time: managers, and whoever it is assigned to. */
    public function work(User $user, Task $task): bool
    {
        return $this->manage($user, $task)
            || ($this->view($user, $task) && $task->assignees()->whereKey($user->id)->exists());
    }
}
