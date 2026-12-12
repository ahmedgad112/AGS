<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('the first super admin is created from the command line', function () {
    $this->artisan('agsync:create-admin')
        ->expectsQuestion('Name', 'Owner')
        ->expectsQuestion('Email', 'Owner@Example.com')
        ->expectsQuestion('Password', 'password')
        ->expectsQuestion('Confirm password', 'password')
        ->assertSuccessful();

    $user = User::where('email', 'owner@example.com')->sole();
    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->hasRole(RoleName::SuperAdmin->value))->toBeTrue();
});

test('an invited employee can set a password and reach the admin area', function () {
    Notification::fake();
    $this->seed(RolePermissionSeeder::class);
    $admin = User::factory()->create()->assignRole(RoleName::Admin->value);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Invited', 'email' => 'invited@example.com', 'roles' => [RoleName::Developer->value], 'is_active' => true,
    ]);
    $this->post(route('logout'));
    $user = User::where('email', 'invited@example.com')->sole();

    $this->post(route('password.update'), [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'a-new-password',
        'password_confirmation' => 'a-new-password',
    ])->assertSessionHasNoErrors();

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
    $this->actingAs($user)->get(route('admin.dashboard'))->assertOk();
});
