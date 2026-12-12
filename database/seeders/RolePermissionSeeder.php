<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\RoleName;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Create missing permissions and default roles. Safe to run again: roles that
     * already exist keep the permissions an administrator gave them.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permission::values() as $permission) {
            PermissionModel::findOrCreate($permission);
        }

        foreach (RoleName::cases() as $name) {
            $role = Role::firstOrCreate(['name' => $name->value, 'guard_name' => 'web']);

            if ($role->wasRecentlyCreated) {
                $role->givePermissionTo(match ($name) {
                    RoleName::Admin => Permission::values(),
                    RoleName::Client, RoleName::SuperAdmin => [],
                    default => [Permission::AdminAccess->value],
                });
            }
        }
    }
}
