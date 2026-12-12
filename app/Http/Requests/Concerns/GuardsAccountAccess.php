<?php

namespace App\Http\Requests\Concerns;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\Validator;

/** Rules shared by every screen that decides what an account may do. */
trait GuardsAccountAccess
{
    /**
     * Refuse access beyond the actor's own, and keep at least one active Super Admin.
     *
     * @param  array<int, string>  $roles  The roles the account would end up with.
     */
    protected function guardAccess(Validator $validator, string $field, array $roles, bool $active, ?User $target): void
    {
        $exceedsActor = Role::with('permissions')->whereIn('name', $roles)->get()
            ->contains(fn (Role $role): bool => $role->name === RoleName::SuperAdmin->value
                ? ! $this->user()->isSuperAdmin()
                : ! $this->user()->holdsAll($role->permissions->pluck('name')->all()));

        if ($exceedsActor) {
            $validator->errors()->add($field, __('messages.roles.beyond_your_access'));
        }

        $keepsSuperAdmin = $active && in_array(RoleName::SuperAdmin->value, $roles, true);

        if ($target?->isLastActiveSuperAdmin() && ! $keepsSuperAdmin) {
            $validator->errors()->add($field, __('messages.users.last_super_admin'));
        }
    }
}
