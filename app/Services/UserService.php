<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class UserService
{
    /**
     * Create an account and email its owner a link to choose a password.
     *
     * @param  array{name: string, email: string, roles: array<int, string>, is_active: bool, permissions?: array<int, string>|null}  $data
     */
    public function create(array $data): User
    {
        $user = DB::transaction(function () use ($data): User {
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => Str::random(40)]);
            $user->forceFill(['is_active' => $data['is_active'], 'locale' => app()->getLocale()])->save();
            $this->syncRoles($user, $data['roles']);
            $this->syncPermissions($user, $data['permissions'] ?? null);

            return $user;
        });

        Password::sendResetLink(['email' => $user->email]);

        return $user;
    }

    /** @param  array{name: string, email: string, roles: array<int, string>, is_active: bool, permissions?: array<int, string>|null}  $data */
    public function update(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data): void {
            $user->fill(['name' => $data['name'], 'email' => $data['email']]);
            $user->forceFill(['is_active' => $data['is_active']]);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();
            $this->syncRoles($user, $data['roles']);
            $this->syncPermissions($user, $data['permissions'] ?? null);
        });

        if ($user->wasChanged('email')) {
            $user->sendEmailVerificationNotification();
        }
    }

    /** @param  array<int, string>  $roles */
    private function syncRoles(User $user, array $roles): void
    {
        $before = $user->getRoleNames()->sort()->values()->all();
        $user->syncRoles($roles);
        $after = $user->getRoleNames()->sort()->values()->all();

        if ($before !== $after) {
            AuditLog::record($user, 'roles_changed', ['roles' => $before], ['roles' => $after]);
        }
    }

    /** @param  array<int, string>|null  $permissions  Null leaves them unchanged. */
    private function syncPermissions(User $user, ?array $permissions): void
    {
        if ($permissions === null) {
            return;
        }

        $before = $user->getDirectPermissions()->pluck('name')->sort()->values()->all();
        $user->syncPermissions($permissions);
        $after = $user->getDirectPermissions()->pluck('name')->sort()->values()->all();

        if ($before !== $after) {
            AuditLog::record($user, 'permissions_changed', ['permissions' => $before], ['permissions' => $after]);
        }
    }
}
