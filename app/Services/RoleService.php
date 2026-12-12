<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class RoleService
{
    /** @param  array{name: string, permissions: array<int, string>}  $data */
    public function save(Role $role, array $data): void
    {
        DB::transaction(function () use ($role, $data): void {
            $role->fill(['name' => $data['name']])->save();
            $before = $role->permissions()->pluck('name')->sort()->values()->all();
            $role->syncPermissions($data['permissions']);
            $after = $role->permissions()->pluck('name')->sort()->values()->all();

            if ($before !== $after) {
                AuditLog::record($role, 'permissions_changed', ['permissions' => $before], ['permissions' => $after]);
            }
        });
    }
}
