<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /** Nobody may edit an account that holds more than they do. */
    public function manage(User $actor, User $target): bool
    {
        return $actor->covers($target);
    }
}
