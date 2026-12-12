<?php

use App\Enums\Permission;
use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->super = User::factory()->create()->assignRole(RoleName::SuperAdmin->value);
    $this->admin = User::factory()->create()->assignRole(RoleName::Admin->value);
});

/** A staff member whose only extra power is managing roles and users. */
function limitedManager(): User
{
    $role = Role::create(['name' => 'Limited']);
    $role->givePermissionTo(['admin.access', 'roles.view', 'roles.create', 'roles.update', 'users.view', 'users.create', 'users.update']);

    return User::factory()->create()->assignRole($role);
}

test('creating a user sends a password setup link', function () {
    Notification::fake();

    $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'New Dev', 'email' => 'Dev@Example.com', 'roles' => [RoleName::Developer->value], 'is_active' => true,
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index'));

    $user = User::where('email', 'dev@example.com')->sole();
    expect($user->hasRole(RoleName::Developer->value))->toBeTrue();
    Notification::assertSentTo($user, ResetPassword::class);
});

test('a user can be updated and deactivated', function () {
    $user = User::factory()->create()->assignRole(RoleName::Developer->value);

    $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
        'name' => 'Renamed', 'email' => $user->email, 'roles' => [RoleName::Designer->value], 'is_active' => false,
    ])->assertSessionHasNoErrors();

    expect($user->refresh())->name->toBe('Renamed')->is_active->toBeFalse()
        ->and($user->getRoleNames()->all())->toBe([RoleName::Designer->value]);
});

test('custom roles can be created, updated and deleted', function () {
    $this->actingAs($this->admin)->post(route('admin.roles.store'), [
        'name' => 'QA', 'permissions' => [Permission::AdminAccess->value],
    ])->assertSessionHasNoErrors();
    $role = Role::findByName('QA');

    $this->put(route('admin.roles.update', $role), [
        'name' => 'Quality', 'permissions' => [Permission::AdminAccess->value, Permission::UsersView->value],
    ])->assertSessionHasNoErrors();
    expect($role->refresh()->name)->toBe('Quality')->and($role->permissions)->toHaveCount(2);

    $this->delete(route('admin.roles.destroy', $role))->assertSessionHasNoErrors();
    expect(Role::where('name', 'Quality')->exists())->toBeFalse();
});

test('default roles cannot be renamed or deleted', function () {
    $role = Role::findByName(RoleName::Developer->value);

    $this->actingAs($this->super)->delete(route('admin.roles.destroy', $role))->assertForbidden();
    $this->put(route('admin.roles.update', $role), ['name' => 'Other', 'permissions' => []])
        ->assertSessionHasErrors('name');
    $this->put(route('admin.roles.update', Role::findByName(RoleName::SuperAdmin->value)), ['name' => 'Super Admin', 'permissions' => []])
        ->assertForbidden();
});

test('nobody can grant permissions they do not hold', function () {
    $manager = limitedManager();

    $this->actingAs($manager)->post(route('admin.roles.store'), [
        'name' => 'Sneaky', 'permissions' => [Permission::SettingsUpdate->value],
    ])->assertSessionHasErrors('permissions');

    $this->post(route('admin.users.store'), [
        'name' => 'X', 'email' => 'x@example.com', 'roles' => [RoleName::Admin->value], 'is_active' => true,
    ])->assertSessionHasErrors('roles');

    expect(User::where('email', 'x@example.com')->exists())->toBeFalse();
});

test('a more privileged account cannot be taken over', function () {
    $this->actingAs(limitedManager())->put(route('admin.users.update', $this->super), [
        'name' => 'Owned', 'email' => 'attacker@example.com', 'roles' => [], 'is_active' => true,
    ])->assertForbidden();

    expect($this->super->refresh()->email)->not->toBe('attacker@example.com');
});

test('the last super admin cannot be demoted, deactivated or deleted', function () {
    $payload = ['name' => $this->super->name, 'email' => $this->super->email];

    $this->actingAs($this->super)
        ->put(route('admin.users.update', $this->super), [...$payload, 'roles' => [], 'is_active' => true])
        ->assertSessionHasErrors('roles');
    $this->put(route('admin.users.update', $this->super), [...$payload, 'roles' => [RoleName::SuperAdmin->value], 'is_active' => false])
        ->assertSessionHasErrors('roles');
    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrors('password');

    expect($this->super->refresh())->is_active->toBeTrue()
        ->and($this->super->hasRole(RoleName::SuperAdmin->value))->toBeTrue();
});
