<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** An active account with access to the admin area; client accounts never qualify. */
class StaffAccount implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $user = is_numeric($value) ? User::find((int) $value) : null;

        if (! $user instanceof User || ! $user->is_active || ! $user->isStaff()) {
            $fail(__('messages.projects.not_staff'));
        }
    }
}
