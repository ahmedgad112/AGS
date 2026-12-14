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
     * Create missing permissions and default roles. Safe to run again: a default role receives a
     * permission only when it is new to this database, so anything an administrator removed stays
     * removed. That includes the Admin role, which starts with everything.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $known = PermissionModel::pluck('name')->all();
        $new = array_values(array_diff(Permission::values(), $known));

        foreach ($new as $permission) {
            PermissionModel::findOrCreate($permission);
        }

        foreach (RoleName::cases() as $name) {
            $role = Role::firstOrCreate(['name' => $name->value, 'guard_name' => 'web']);
            $defaults = $this->defaults($name);
            $grant = $role->wasRecentlyCreated ? $defaults : array_values(array_intersect($defaults, $new));

            if ($grant !== []) {
                $role->givePermissionTo($grant);
            }
        }
    }

    /** @return list<string> */
    private function defaults(RoleName $role): array
    {
        $staff = [Permission::AdminAccess, Permission::ProjectsView];

        $permissions = match ($role) {
            RoleName::Admin => Permission::cases(),
            RoleName::SuperAdmin, RoleName::Client => [],
            RoleName::ProjectManager => [
                ...$staff, Permission::ProjectsViewAll, Permission::ProjectsCreate, Permission::ProjectsUpdate,
                Permission::ProjectsManageProgress, Permission::TasksManage,
            ],
            RoleName::Accountant => [...$staff, Permission::ProjectsViewAll, Permission::ProjectsFinancials,
                Permission::InvoicesView, Permission::InvoicesManage, Permission::ExpensesView, Permission::ExpensesManage,
                Permission::QuotationsView, Permission::QuotationsManage, Permission::ContractsView, Permission::ContractsManage],
            default => $staff,
        };

        return array_map(fn (Permission $permission): string => $permission->value, $permissions);
    }
}
