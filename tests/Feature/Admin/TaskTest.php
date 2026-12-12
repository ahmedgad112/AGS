<?php

use App\Enums\RoleName;
use App\Enums\TaskStatus;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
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
    $client = Client::create(['type' => 'individual', 'name' => 'C', 'email' => 'c@example.com', 'registered_on' => '2026-01-01']);
    $make = fn (string $name): Project => Project::create(['name' => $name, 'client_id' => $client->id, 'manager_id' => $this->pm->id, 'status' => 'development', 'priority' => 'medium', 'currency' => 'EGP']);
    $this->project = $make('A');
    $this->project->members()->attach($this->developer);
    $this->other = $make('B');
});

function taskPayload(array $overrides = []): array
{
    return [
        'project_id' => test()->project->id, 'title' => 'Build', 'priority' => 'medium', 'status' => 'todo',
        'progress' => 0, 'assignees' => [test()->developer->id], ...$overrides,
    ];
}

function makeTask(array $overrides = []): Task
{
    test()->actingAs(test()->pm)->post(route('admin.tasks.store'), taskPayload($overrides))->assertSessionHasNoErrors();

    return Task::latest('id')->first();
}

test('a new task is assigned and the assignee is told once', function () {
    $task = makeTask();

    Notification::assertSentTo($this->developer, Assigned::class);
    $this->put(route('admin.tasks.update', $task), taskPayload(['title' => 'Renamed']))->assertSessionHasNoErrors();
    Notification::assertSentToTimes($this->developer, Assigned::class, 1);
});

test('only people on the project see and touch its tasks', function () {
    $task = makeTask();
    $this->post(route('admin.tasks.files.store', $task), ['file' => UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n%a")]);
    $file = $task->attachments()->sole();

    $this->actingAs($this->outsider)->get(route('admin.tasks.show', $task))->assertForbidden();
    $this->patch(route('admin.tasks.move', $task), ['status' => 'completed'])->assertForbidden();
    $this->post(route('admin.tasks.comments.store', $task), ['body' => 'x'])->assertForbidden();
    $this->post(route('admin.tasks.time.store', $task), ['hours' => '1', 'worked_on' => '2026-12-01'])->assertForbidden();
    $this->get(route('admin.tasks.files.download', [$task, $file]))->assertForbidden();
    $this->get(route('admin.tasks.index'))->assertInertia(fn ($page) => $page->has('tasks', 0));
});

test('an assignee moves, comments and logs time but cannot edit', function () {
    $task = makeTask();

    $this->actingAs($this->developer)->patch(route('admin.tasks.move', $task), ['status' => 'in_progress', 'position' => 0])
        ->assertSessionHasNoErrors();
    $this->post(route('admin.tasks.comments.store', $task), ['body' => 'On it'])->assertSessionHasNoErrors();
    $this->post(route('admin.tasks.time.store', $task), ['hours' => '1.5', 'worked_on' => now()->toDateString()])->assertSessionHasNoErrors();
    $this->post(route('admin.tasks.time.store', $task), ['hours' => '2.25', 'worked_on' => now()->toDateString()]);

    expect($task->fresh()->status)->toBe(TaskStatus::InProgress);
    $this->get(route('admin.tasks.show', $task))->assertInertia(fn ($page) => $page->where('task.actual_hours', '3.75')->has('comments', 1));
    $this->put(route('admin.tasks.update', $task), taskPayload())->assertForbidden();
    $this->delete(route('admin.tasks.destroy', $task))->assertForbidden();
});

test('assignees, milestones and parents must belong to the same project', function () {
    $foreignMilestone = $this->other->milestones()->create(['title' => 'M']);
    $foreignTask = makeTask(['project_id' => $this->other->id, 'assignees' => []]);

    $this->post(route('admin.tasks.store'), taskPayload([
        'assignees' => [$this->outsider->id], 'milestone_id' => $foreignMilestone->id,
        'parent_id' => $foreignTask->id, 'dependencies' => [$foreignTask->id],
    ]))->assertSessionHasErrors(['assignees.0', 'milestone_id', 'parent_id', 'dependencies.0']);
});

test('dependencies cannot form a loop', function () {
    $a = makeTask(['title' => 'A']);
    $b = makeTask(['title' => 'B', 'dependencies' => [$a->id]]);
    $c = makeTask(['title' => 'C', 'dependencies' => [$b->id]]);

    $this->put(route('admin.tasks.update', $a), taskPayload(['dependencies' => [$c->id]]))
        ->assertSessionHasErrors('dependencies');
    $this->put(route('admin.tasks.update', $a), taskPayload(['dependencies' => [$a->id]]))
        ->assertSessionHasErrors();
});

test('a task cannot be completed before what it depends on', function () {
    $first = makeTask();
    $second = makeTask(['dependencies' => [$first->id]]);

    $this->patch(route('admin.tasks.move', $second), ['status' => 'completed'])->assertSessionHasErrors('status');
    $this->patch(route('admin.tasks.move', $first), ['status' => 'completed'])->assertSessionHasNoErrors();
    $this->patch(route('admin.tasks.move', $second), ['status' => 'completed'])->assertSessionHasNoErrors();

    expect($second->fresh()->progress)->toBe(100)->and($this->project->fresh()->progress)->toBe(100);
});

test('project progress follows its tasks', function () {
    $first = makeTask(['progress' => 50]);
    makeTask();

    expect($this->project->fresh()->progress)->toBe(25);

    $this->delete(route('admin.tasks.destroy', $first));
    expect($this->project->fresh()->progress)->toBe(0);
});

test('the board filters by what is mine', function () {
    makeTask();
    makeTask(['assignees' => []]);

    $this->actingAs($this->developer)->get(route('admin.tasks.index'))->assertInertia(fn ($page) => $page->has('tasks', 2));
    $this->get(route('admin.tasks.index', ['mine' => 1]))->assertInertia(fn ($page) => $page->has('tasks', 1));
});

test('the dashboard and profiles count only what exists and may be seen', function () {
    makeTask(['due_on' => '2026-01-01', 'start_on' => null]);
    $admin = User::factory()->create()->assignRole(RoleName::Admin->value);
    $employee = Employee::create(['user_id' => $this->developer->id, 'employment_type' => 'full_time']);

    $this->actingAs($admin)->get(route('admin.employees.show', $employee))->assertInertia(fn ($page) => $page
        ->where('workload.tasks', 1)->where('workload.overdue', 1)->where('workload.projects', 1));
    $this->get(route('admin.dashboard'))->assertInertia(fn ($page) => $page->where('projects.total', 2));
    $this->actingAs($this->developer)->get(route('admin.dashboard'))->assertInertia(fn ($page) => $page->where('projects.total', 1));
    $this->actingAs($admin)->get(route('admin.clients.show', $this->project->client_id))
        ->assertInertia(fn ($page) => $page->has('projects', 2));
});
