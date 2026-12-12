<?php

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->owner = User::factory()->create()->assignRole(RoleName::SuperAdmin->value);
    $this->admin = User::factory()->create()->assignRole(RoleName::Admin->value);
    $this->developer = User::factory()->create()->assignRole(RoleName::Developer->value);
});

test('the Super Admin can sign in as someone and come back', function () {
    $this->actingAs($this->owner)->post(route('admin.users.impersonate', $this->developer))->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($this->developer);

    $this->get(route('admin.dashboard'))->assertInertia(fn ($page) => $page->where('impersonating', $this->developer->name));
    $this->post(route('impersonation.leave'))->assertRedirect(route('admin.users.index'));
    $this->assertAuthenticatedAs($this->owner);
    expect(session('impersonator_id'))->toBeNull();
});

test('only the Super Admin may, and never as another Super Admin, a disabled account or themselves', function () {
    $this->actingAs($this->admin)->post(route('admin.users.impersonate', $this->developer))->assertForbidden();

    $other = User::factory()->create()->assignRole(RoleName::SuperAdmin->value);
    $disabled = User::factory()->create(['is_active' => false]);

    foreach ([$other, $disabled, $this->owner] as $target) {
        $this->actingAs($this->owner)->post(route('admin.users.impersonate', $target))->assertForbidden();
    }

    $this->assertAuthenticatedAs($this->owner);
});

test('the audit log names who was really acting', function () {
    $this->actingAs($this->owner)->post(route('admin.users.impersonate', $this->developer));
    $this->get(route('admin.dashboard'));

    $visit = AuditLog::latest('id')->first();
    expect($visit->user_id)->toBe($this->developer->id)->and($visit->impersonator_id)->toBe($this->owner->id)
        ->and(AuditLog::where('event', 'impersonation_started')->sole()->user_id)->toBe($this->owner->id);
});

test('the account itself cannot be taken over while signed in as it', function () {
    $this->actingAs($this->owner)->post(route('admin.users.impersonate', $this->developer));

    $this->patch(route('profile.update'), ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
    $this->put(route('user-password.update'), [])->assertForbidden();
    $this->delete(route('profile.destroy'))->assertForbidden();
    $this->post('/user/two-factor-authentication')->assertForbidden();
    $this->post('/user/passkeys')->assertForbidden();
    expect($this->developer->fresh()->email)->not->toBe('x@example.com');
});
