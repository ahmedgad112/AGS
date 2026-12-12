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
     * Create missing permissions and default roles. Safe to run again: roles keep what an
     * administrator gave them, and the Admin role also receives any new permission.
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
                    RoleName::Admin, RoleName::Client, RoleName::SuperAdmin => [],
                    default => [Permission::AdminAccess->value],
                });
            }

            // The Admin role always gains permissions added by later releases.
            if ($name === RoleName::Admin) {
                $role->givePermissionTo(Permission::values());
            }
        }
    }
}
