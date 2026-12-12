<?php

use App\Enums\Permission;
use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('seeder creates the default roles once', function () {
    $this->seed(RolePermissionSeeder::class);

    expect(Role::pluck('name')->sort()->values()->all())
        ->toBe(collect(RoleName::cases())->map->value->sort()->values()->all());
});

test('super admin passes any ability and client cannot reach admin', function () {
    $super = User::factory()->create()->assignRole(RoleName::SuperAdmin->value);
    $client = User::factory()->create()->assignRole(RoleName::Client->value);

    expect(Gate::forUser($super)->allows('anything.at-all'))->toBeTrue()
        ->and($client->can(Permission::AdminAccess->value))->toBeFalse();

    $this->actingAs($client)->get(route('admin.dashboard'))->assertForbidden();
});

test('staff are sent from the dashboard to the admin area', function () {
    $staff = User::factory()->create()->assignRole(RoleName::Developer->value);

    $this->actingAs($staff)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    $this->actingAs($staff)->get(route('admin.dashboard'))->assertOk();
});

test('admin screens require their permission', function (string $route) {
    $staff = User::factory()->create()->assignRole(RoleName::Developer->value);

    $this->actingAs($staff)->get(route($route))->assertForbidden();
})->with(['admin.users.index', 'admin.roles.index', 'admin.settings.edit', 'admin.audit-logs.index']);

test('default roles receive new permissions once and keep what was removed', function () {
    $developer = App\Models\Role::findByName(RoleName::Developer->value);
    $developer->revokePermissionTo(Permission::ProjectsView->value);
    $this->seed(RolePermissionSeeder::class);
    expect($developer->fresh()->hasPermissionTo(Permission::ProjectsView->value))->toBeFalse();

    Spatie\Permission\Models\Permission::findByName(Permission::ProjectsView->value)->delete();
    $this->seed(RolePermissionSeeder::class);
    expect($developer->fresh()->hasPermissionTo(Permission::ProjectsView->value))->toBeTrue();
});
