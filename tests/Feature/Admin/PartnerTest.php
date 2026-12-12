<?php

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Partner;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Notification::fake();
    $this->pm = User::factory()->create()->assignRole(RoleName::ProjectManager->value);
    $this->admin = User::factory()->create()->assignRole(RoleName::Admin->value);
    $this->client = Client::create(['type' => 'individual', 'name' => 'C', 'email' => 'c@example.com', 'registered_on' => '2026-01-01']);
    $this->partner = Partner::create(['name' => 'Nour', 'default_commission_percent' => '20']);
});

function referralPayload(array $overrides = []): array
{
    return [
        'name' => 'Clinic', 'client_id' => test()->client->id, 'manager_id' => test()->pm->id,
        'status' => 'new', 'priority' => 'high', 'currency' => 'EGP', 'contract_value' => '50000.10',
        'partner_id' => test()->partner->id,
        ...$overrides,
    ];
}

function referredProject(array $overrides = [], ?User $as = null): Project
{
    test()->actingAs($as ?? test()->admin)->post(route('admin.projects.store'), referralPayload($overrides))
        ->assertSessionHasNoErrors();

    return Project::latest('id')->first();
}

test('the company percentage is copied to the project and the amounts follow the contract value', function () {
    $project = referredProject();
    $this->partner->update(['default_commission_percent' => '35']);

    expect($project->fresh())->partner_commission_percent->toBe('20.00')
        ->and($project->commissionAmount())->toBe('10000.02')
        ->and($project->netAmount())->toBe('40000.08');

    $this->get(route('admin.projects.show', $project))->assertInertia(fn ($page) => $page
        ->where('project.partner', 'Nour')
        ->where('project.partner_commission_percent', '20.00')
        ->where('project.commission_amount', '10000.02')
        ->where('project.net_amount', '40000.08'));
    expect(AuditLog::all()->toJson())->not->toContain('commission_percent');
});

test('a financial user sets the percentage, and clearing the company clears it', function () {
    $project = referredProject(['partner_commission_percent' => '12.5']);
    expect($project->partner_commission_percent)->toBe('12.50');

    $this->put(route('admin.projects.update', $project), referralPayload(['partner_id' => null, 'partner_commission_percent' => '12.5']))
        ->assertSessionHasNoErrors();
    expect($project->fresh())->partner_id->toBeNull()->partner_commission_percent->toBeNull()
        ->and($project->fresh()->commissionAmount())->toBeNull();

    $this->put(route('admin.projects.update', $project), referralPayload(['partner_commission_percent' => '101']))
        ->assertSessionHasErrors('partner_commission_percent');
});

test('without the financial permission the percentage is neither seen nor changed', function () {
    $project = referredProject(['partner_commission_percent' => '1'], $this->pm);
    expect($project->partner_commission_percent)->toBe('20.00');

    $project->update(['partner_commission_percent' => '15']);
    $this->put(route('admin.projects.update', $project), referralPayload(['partner_commission_percent' => '99']))
        ->assertSessionHasNoErrors();
    expect($project->fresh()->partner_commission_percent)->toBe('15.00');

    $this->get(route('admin.projects.show', $project))->assertInertia(fn ($page) => $page
        ->where('project.partner', 'Nour')
        ->missing('project.partner_commission_percent')
        ->missing('project.commission_amount')
        ->missing('project.net_amount'));
    $this->get(route('admin.projects.edit', $project))->assertInertia(fn ($page) => $page
        ->missing('project.partner_commission_percent')
        ->missing('options.partners.0.percent'));
    $this->get(route('admin.partners.index'))->assertForbidden();
});

test('an archived company cannot be chosen but stays on its projects', function () {
    $project = referredProject();
    $this->delete(route('admin.partners.destroy', $this->partner))->assertSessionHasNoErrors();

    $this->post(route('admin.projects.store'), referralPayload())->assertSessionHasErrors('partner_id');
    $this->put(route('admin.projects.update', $project), referralPayload())->assertSessionHasNoErrors();
    expect($project->fresh()->partner->name)->toBe('Nour');

    $this->put(route('admin.partners.restore', $this->partner->id))->assertSessionHasNoErrors();
    expect($this->partner->fresh()->trashed())->toBeFalse();
});

test('companies are added and edited with a unique name', function () {
    $this->actingAs($this->admin)->post(route('admin.partners.store'), ['name' => 'Sama', 'default_commission_percent' => '15'])
        ->assertSessionHasNoErrors();
    $this->post(route('admin.partners.store'), ['name' => 'Nour', 'default_commission_percent' => '15'])
        ->assertSessionHasErrors('name');
    $this->put(route('admin.partners.update', $this->partner), ['name' => 'Nour', 'default_commission_percent' => '25'])
        ->assertSessionHasNoErrors();

    $this->get(route('admin.partners.index'))->assertInertia(fn ($page) => $page
        ->component('admin/partners/Index')
        ->has('partners', 2)
        ->where('partners.0.default_commission_percent', '25.00'));
});

test('the project list shows who brought each project and filters by it', function () {
    referredProject(['name' => 'Referred']);
    referredProject(['name' => 'Own', 'partner_id' => null]);

    $this->get(route('admin.projects.index', ['source' => 'mine']))->assertInertia(fn ($page) => $page
        ->has('projects.data', 1)->where('projects.data.0.name', 'Own')->where('projects.data.0.partner', null));
    $this->get(route('admin.projects.index', ['source' => $this->partner->id]))->assertInertia(fn ($page) => $page
        ->has('projects.data', 1)->where('projects.data.0.partner', 'Nour'));
    $this->get(route('admin.projects.index'))->assertInertia(fn ($page) => $page->has('projects.data', 2));
});

test('a company needs only a name, and its projects then carry no percentage until one is typed', function () {
    $this->actingAs($this->admin)->post(route('admin.partners.store'), ['name' => 'Bare'])->assertSessionHasNoErrors();
    $bare = Partner::where('name', 'Bare')->sole();

    $project = referredProject(['partner_id' => $bare->id]);

    expect($bare->default_commission_percent)->toBeNull()
        ->and($project->partner_commission_percent)->toBeNull()
        ->and($project->commissionAmount())->toBeNull();
});
