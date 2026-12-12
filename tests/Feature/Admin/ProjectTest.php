<?php

use App\Enums\Permission;
use App\Enums\ProjectStatus;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\PortfolioProject;
use App\Models\Project;
use App\Models\User;
use App\Notifications\Assigned;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
    Notification::fake();
    $this->pm = User::factory()->create()->assignRole(RoleName::ProjectManager->value);
    $this->developer = User::factory()->create()->assignRole(RoleName::Developer->value);
    $this->outsider = User::factory()->create()->assignRole(RoleName::Developer->value);
    $this->accountant = User::factory()->create()->assignRole(RoleName::Accountant->value);
    $this->admin = User::factory()->create()->assignRole(RoleName::Admin->value);
    $this->client = Client::create(['type' => 'individual', 'name' => 'C', 'email' => 'c@example.com', 'registered_on' => '2026-01-01']);
});

function projectPayload(array $overrides = []): array
{
    return [
        'name' => 'Clinic', 'client_id' => test()->client->id, 'manager_id' => test()->pm->id,
        'members' => [test()->developer->id], 'status' => 'new', 'priority' => 'high', 'currency' => 'EGP',
        'contract_value' => '50000.10', 'internal_cost' => '12345.67', 'internal_notes' => 'SECRET-NOTE',
        'client_notes' => 'Public summary', 'repository_url' => 'https://git.example.com/secret',
        ...$overrides,
    ];
}

function makeProject(array $overrides = [], ?User $as = null): Project
{
    test()->actingAs($as ?? test()->admin)->post(route('admin.projects.store'), projectPayload($overrides))
        ->assertSessionHasNoErrors();

    return Project::latest('id')->first();
}

test('a project gets a code, a status history and tells the people assigned', function () {
    $project = makeProject();

    expect($project->code)->toBe(sprintf('PRJ-%05d', $project->id))
        ->and($project->statusHistory()->sole()->to_status)->toBe(ProjectStatus::New)
        ->and($project->contract_value)->toBe('50000.10');
    Notification::assertSentTo([$this->pm, $this->developer], Assigned::class);
    Notification::assertNotSentTo([$this->outsider, $this->admin], Assigned::class);
});

test('status changes are recorded once with who made them', function () {
    $project = makeProject();

    $this->put(route('admin.projects.update', $project), projectPayload(['status' => 'development', 'status_note' => 'Kickoff']))
        ->assertSessionHasNoErrors();
    $this->put(route('admin.projects.update', $project), projectPayload(['status' => 'development']));

    $history = $project->statusHistory()->latest('id')->get();
    expect($history)->toHaveCount(2)->and($history[0]->note)->toBe('Kickoff')->and($history[0]->from_status)->toBe(ProjectStatus::New);
});

test('people only reach the projects they belong to', function () {
    $project = makeProject();
    $this->post(route('admin.projects.files.store', $project), [
        'file' => UploadedFile::fake()->createWithContent('spec.pdf', "%PDF-1.4\n%spec"),
    ])->assertSessionHasNoErrors();
    $file = $project->attachments()->sole();

    $this->actingAs($this->developer)->get(route('admin.projects.show', $project))->assertOk();
    $this->get(route('admin.projects.files.download', [$project, $file]))->assertOk();
    $this->get(route('admin.projects.index'))->assertInertia(fn ($page) => $page->has('projects.data', 1));

    $this->actingAs($this->outsider)->get(route('admin.projects.show', $project))->assertForbidden();
    $this->get(route('admin.projects.files.download', [$project, $file]))->assertForbidden();
    $this->get(route('admin.projects.index'))->assertInertia(fn ($page) => $page->has('projects.data', 0));
    $this->put(route('admin.projects.update', $project), projectPayload())->assertForbidden();
});

test('money is shown and changed only with the financial permission', function () {
    $project = makeProject();

    $this->actingAs($this->pm)->get(route('admin.projects.show', $project))
        ->assertInertia(fn ($page) => $page->missing('project.internal_cost'));
    $this->put(route('admin.projects.update', $project), projectPayload(['internal_cost' => '1', 'contract_value' => '1']))
        ->assertSessionHasNoErrors();
    expect($project->fresh())->internal_cost->toBe('12345.67')->contract_value->toBe('50000.10');

    $this->actingAs($this->accountant)->get(route('admin.projects.show', $project))
        ->assertInertia(fn ($page) => $page->where('project.internal_cost', '12345.67'));
    expect(AuditLog::all()->toJson())->not->toContain('12345.67');
});

test('progress follows weighted milestones unless overridden', function () {
    $project = makeProject();
    $milestone = fn (int $weight, int $progress) => $this->post(route('admin.projects.milestones.store', $project), [
        'title' => "M{$weight}", 'weight' => $weight, 'progress' => $progress,
    ])->assertSessionHasNoErrors();

    $milestone(3, 100);
    $milestone(1, 0);
    expect($project->fresh()->progress)->toBe(75);

    $this->put(route('admin.projects.progress', $project), ['progress_override' => 40, 'reason' => 'Client feedback'])
        ->assertSessionHasNoErrors();
    expect($project->fresh()->progress)->toBe(40)
        ->and(AuditLog::where('event', 'progress_override')->exists())->toBeTrue();

    $this->put(route('admin.projects.progress', $project), ['progress_override' => null, 'reason' => 'Back to automatic']);
    expect($project->fresh()->progress)->toBe(75);

    $this->actingAs($this->developer)->put(route('admin.projects.progress', $project), ['progress_override' => 100, 'reason' => 'x'])
        ->assertForbidden();
});

test('zero weights give zero progress', function () {
    $project = makeProject();

    $this->post(route('admin.projects.milestones.store', $project), ['title' => 'M', 'weight' => 0, 'progress' => 100])
        ->assertSessionHasNoErrors();

    expect($project->fresh()->progress)->toBe(0);
});

test('a client account cannot be a member or a manager', function () {
    $account = User::factory()->create()->assignRole(RoleName::Client->value);

    $this->actingAs($this->admin)->post(route('admin.projects.store'), projectPayload(['members' => [$account->id]]))
        ->assertSessionHasErrors('members.0');
    $this->post(route('admin.projects.store'), projectPayload(['manager_id' => $account->id]))
        ->assertSessionHasErrors('manager_id');
});

test('overdue counts late unfinished projects only', function () {
    makeProject(['due_on' => '2026-12-01']);
    makeProject(['due_on' => '2026-12-01', 'status' => 'completed']);
    makeProject(['due_on' => '2027-06-01']);

    $this->travelTo('2026-12-15');

    expect(Project::overdue()->count())->toBe(1);
});

test('publishing to the portfolio copies only safe fields, as a draft', function () {
    $project = makeProject(['live_url' => 'https://example.com']);

    $this->post(route('admin.projects.portfolio', $project))->assertSessionHasNoErrors();
    $this->post(route('admin.projects.portfolio', $project));

    $entry = PortfolioProject::sole();
    expect($entry->is_published)->toBeFalse()
        ->and($entry->title_en)->toBe('Clinic')
        ->and($entry->summary_en)->toBe('Public summary')
        ->and($entry->client_name)->toBeNull()
        ->and($entry->toJson())->not->toContain('SECRET-NOTE')->not->toContain('12345')->not->toContain('git.example.com');

    $this->actingAs($this->developer)->post(route('admin.projects.portfolio', $project))->assertForbidden();
});

test('a manager of projects without the create permission cannot create one', function () {
    $this->actingAs($this->developer)->get(route('admin.projects.create'))->assertForbidden();
    expect($this->developer->can(Permission::ProjectsCreate->value))->toBeFalse();
});

test('a Super Admin can be chosen for a project', function () {
    $owner = User::factory()->create()->assignRole(RoleName::SuperAdmin->value);

    $this->actingAs($this->admin)->get(route('admin.projects.create'))
        ->assertInertia(fn ($page) => $page->where('options.staff', fn ($staff) => collect($staff)->contains('id', $owner->id)));
});

test('project form errors are Arabic for an Arabic user', function () {
    $this->admin->forceFill(['locale' => 'ar'])->save();

    $this->actingAs($this->admin)->post(route('admin.projects.store'), projectPayload(['client_id' => null]))
        ->assertSessionHasErrors(['client_id' => 'حقل العميل مطلوب.']);
});
