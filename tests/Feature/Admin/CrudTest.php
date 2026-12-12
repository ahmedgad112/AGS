<?php

use App\Enums\Permission;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ContactMessage;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Faq;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission as PermissionModel;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
    Notification::fake();
    $this->super = User::factory()->create()->assignRole(RoleName::SuperAdmin->value);
    $this->client = Client::create(['type' => 'individual', 'name' => 'C', 'email' => 'c@example.com', 'registered_on' => '2026-01-01']);
    $this->project = Project::create(['name' => 'P', 'client_id' => $this->client->id, 'manager_id' => $this->super->id, 'status' => 'new', 'priority' => 'low', 'currency' => 'EGP']);
    $this->task = $this->project->tasks()->create(['title' => 'T', 'status' => 'todo', 'priority' => 'low']);
});

function pdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n%a");
}

function lead(): Lead
{
    return Lead::create(['name' => 'L', 'email' => 'l@example.com', 'phone' => '0100000000', 'description' => 'd', 'preferred_contact' => 'email', 'status' => 'new', 'locale' => 'en']);
}

test('every admin screen opens with real records', function () {
    $this->seed(ContentSeeder::class);
    $lead = lead();
    ContactMessage::create(['name' => 'M', 'email' => 'm@example.com', 'subject' => 's', 'message' => 'm']);
    $employee = Employee::create(['user_id' => $this->super->id, 'employment_type' => 'full_time']);
    $role = Role::create(['name' => 'Custom']);
    $faq = Faq::create(['question_en' => 'Q']);
    $this->actingAs($this->super);

    $urls = [
        route('admin.dashboard'), route('admin.users.index'), route('admin.users.create'), route('admin.users.edit', $this->super),
        route('admin.roles.index'), route('admin.roles.create'), route('admin.roles.edit', $role),
        route('admin.settings.edit'), route('admin.audit-logs.index'),
        route('admin.leads.index'), route('admin.leads.show', $lead), route('admin.messages.index'),
        route('admin.clients.index'), route('admin.clients.create'), route('admin.clients.show', $this->client),
        route('admin.clients.edit', $this->client), route('admin.clients.export'),
        route('admin.employees.index'), route('admin.employees.create'), route('admin.employees.show', $employee), route('admin.employees.edit', $employee),
        route('admin.projects.index'), route('admin.projects.create'), route('admin.projects.show', $this->project), route('admin.projects.edit', $this->project),
        route('admin.tasks.index'), route('admin.tasks.create', ['project' => $this->project->id]), route('admin.tasks.show', $this->task), route('admin.tasks.edit', $this->task),
        route('admin.content.edit', ['faqs', $faq->id]),
    ];

    foreach (['services', 'portfolio', 'categories', 'technologies', 'testimonials', 'faqs', 'team', 'achievements', 'sections', 'pages'] as $type) {
        $urls[] = route('admin.content.index', $type);
        $urls[] = route('admin.content.create', $type);
    }

    foreach ($urls as $url) {
        expect($this->get($url)->baseResponse->getStatusCode())->toBe(200, $url);
    }
});

test('leads and messages can be deleted only with the permission', function () {
    $lead = lead();
    $message = ContactMessage::create(['name' => 'M', 'email' => 'm@example.com', 'subject' => 's', 'message' => 'm']);
    $developer = User::factory()->create()->assignRole(RoleName::Developer->value);

    $this->actingAs($developer)->delete(route('admin.leads.destroy', $lead))->assertForbidden();
    $this->actingAs($this->super)->delete(route('admin.leads.destroy', $lead))->assertRedirect();
    $this->delete(route('admin.messages.destroy', $message))->assertRedirect();

    expect(Lead::count())->toBe(0)->and(ContactMessage::count())->toBe(0);
});

test('files are removed from disk as well as the list', function () {
    $this->actingAs($this->super);
    $this->post(route('admin.projects.files.store', $this->project), ['file' => pdf()]);
    $this->post(route('admin.tasks.files.store', $this->task), ['file' => pdf()]);
    $this->post(route('admin.clients.documents.store', $this->client), ['document' => pdf()]);

    foreach ([
        [$this->project, 'admin.projects.files.destroy'],
        [$this->task, 'admin.tasks.files.destroy'],
        [$this->client, 'admin.clients.documents.destroy'],
    ] as [$owner, $route]) {
        $file = $owner->attachments()->sole();
        $this->delete(route($route, [$owner, $file]))->assertRedirect();
        Storage::disk('local')->assertMissing($file->path);
        expect($owner->attachments()->count())->toBe(0);
    }
});

test('people remove their own time and comments, not other people\'s', function () {
    $developer = User::factory()->create()->assignRole(RoleName::Developer->value);
    $this->project->members()->attach($developer);
    $mine = $this->task->comments()->create(['body' => 'x', 'user_id' => $developer->id]);
    $theirs = $this->task->comments()->create(['body' => 'y', 'user_id' => $this->super->id]);
    $entry = $this->task->timeEntries()->create(['hours' => 1, 'worked_on' => '2026-01-01', 'user_id' => $this->super->id]);

    $this->actingAs($developer)->delete(route('admin.tasks.comments.destroy', [$this->task, $theirs]))->assertForbidden();
    $this->delete(route('admin.tasks.time.destroy', [$this->task, $entry]))->assertForbidden();
    $this->delete(route('admin.tasks.comments.destroy', [$this->task, $mine]))->assertRedirect();
    $this->actingAs($this->super)->delete(route('admin.tasks.time.destroy', [$this->task, $entry]))->assertRedirect();

    expect($this->task->comments()->count())->toBe(1)->and($this->task->timeEntries()->count())->toBe(0);
});

test('updates, communications, departments and archived projects can be changed', function () {
    $this->actingAs($this->super);
    $update = $this->project->updates()->create(['title' => 'A', 'body' => 'B', 'user_id' => $this->super->id]);
    $this->put(route('admin.projects.updates.update', [$this->project, $update]), ['title' => 'New', 'body' => 'B', 'client_visible' => false])
        ->assertSessionHasNoErrors();
    expect($update->fresh()->title)->toBe('New');
    $this->delete(route('admin.projects.updates.destroy', [$this->project, $update]))->assertRedirect();

    $note = $this->client->communications()->create(['type' => 'call', 'summary' => 's', 'occurred_at' => now()]);
    $this->delete(route('admin.clients.communications.destroy', [$this->client, $note]))->assertRedirect();

    $department = Department::create(['name_en' => 'Old', 'name_ar' => 'قديم']);
    $this->put(route('admin.departments.update', $department), ['name_en' => 'Engineering', 'name_ar' => 'الهندسة'])
        ->assertSessionHasNoErrors();
    expect($department->fresh()->getAttribute('name_en'))->toBe('Engineering');

    $this->delete(route('admin.projects.destroy', $this->project));
    $this->get(route('admin.projects.index', ['archived' => 1]))->assertInertia(fn ($page) => $page->has('projects.data', 1));
    $this->put(route('admin.projects.restore', $this->project->id))->assertRedirect();
    expect($this->project->fresh()->trashed())->toBeFalse()->and($update->newQuery()->count())->toBe(0);
});

test('a permission removed from the Admin role stays removed, and new ones still arrive', function () {
    $admin = Role::findByName(RoleName::Admin->value);
    $admin->revokePermissionTo(Permission::LeadsDelete->value);
    $this->seed(RolePermissionSeeder::class);
    expect($admin->fresh()->hasPermissionTo(Permission::LeadsDelete->value))->toBeFalse();

    PermissionModel::findByName(Permission::LeadsDelete->value)->delete();
    $this->seed(RolePermissionSeeder::class);
    expect($admin->fresh()->hasPermissionTo(Permission::LeadsDelete->value))->toBeTrue();
});

test('one person can be given extra permissions', function () {
    $developer = User::factory()->create()->assignRole(RoleName::Developer->value);
    $payload = ['name' => $developer->name, 'email' => $developer->email, 'roles' => [RoleName::Developer->value], 'is_active' => true];
    $this->actingAs($developer)->get(route('admin.clients.index'))->assertForbidden();

    $this->actingAs($this->super)->put(route('admin.users.update', $developer), [...$payload, 'permissions' => [Permission::ClientsView->value]])
        ->assertSessionHasNoErrors();

    $this->actingAs($developer->fresh())->get(route('admin.clients.index'))->assertOk();
});

test('extra permissions must be usable, within the actor\'s own, and never on a client', function () {
    $target = User::factory()->create();
    $payload = ['name' => $target->name, 'email' => $target->email, 'is_active' => true];
    $manager = Role::create(['name' => 'Limited']);
    $manager->givePermissionTo(['admin.access', 'users.view', 'users.update']);
    $limited = User::factory()->create()->assignRole($manager);

    $this->actingAs($this->super)->put(route('admin.users.update', $target), [...$payload, 'roles' => [], 'permissions' => [Permission::ClientsView->value]])
        ->assertSessionHasErrors('permissions');
    $this->put(route('admin.users.update', $target), [...$payload, 'roles' => [RoleName::Client->value], 'permissions' => [Permission::AdminAccess->value]])
        ->assertSessionHasErrors('permissions');
    $this->actingAs($limited)->put(route('admin.users.update', $target), [...$payload, 'roles' => [], 'permissions' => ['admin.access', 'settings.view']])
        ->assertSessionHasErrors('permissions');

    $strong = User::factory()->create();
    $strong->givePermissionTo('admin.access', 'settings.view');
    $this->put(route('admin.users.update', $strong), ['name' => 'x', 'email' => $strong->email, 'roles' => [], 'is_active' => true])
        ->assertForbidden();
});

test('every permission has a label in both languages', function () {
    foreach (['en', 'ar'] as $lang) {
        $labels = json_decode((string) file_get_contents(resource_path("js/i18n/{$lang}.json")), true)['permissions'];

        foreach (Permission::values() as $permission) {
            [$group, $ability] = explode('.', $permission);
            expect($labels['groups'])->toHaveKey($group)->and($labels['abilities'])->toHaveKey($ability);
        }
    }
});

test('sign-ins, visits, actions, downloads and refusals are all logged without secrets', function () {
    $developer = User::factory()->create()->assignRole(RoleName::Developer->value);

    $this->post(route('login.store'), ['email' => $developer->email, 'password' => 'wrong-secret-value']);
    $this->post(route('login.store'), ['email' => $developer->email, 'password' => 'password']);
    $this->get(route('admin.dashboard'));
    $this->get(route('admin.clients.index'))->assertForbidden();
    $this->post(route('logout'));
    $this->actingAs($this->super)->post(route('admin.projects.files.store', $this->project), ['file' => pdf()]);
    $this->get(route('admin.projects.files.download', [$this->project, $this->project->attachments()->sole()]));

    $logs = AuditLog::all();

    expect($logs->pluck('event')->unique()->values()->all())->toContain('login_failed', 'login', 'visited', 'logout', 'action', 'downloaded', 'created')
        ->and($logs->where('event', 'visited')->pluck('new_values.status'))->toContain(403)
        ->and($logs->toJson())->not->toContain('wrong-secret-value');

    $this->get(route('admin.audit-logs.index', ['kind' => 'sign_ins', 'user' => $developer->id]))
        ->assertInertia(fn ($page) => $page->loadDeferredProps(fn ($reload) => $reload->has('logs.data', 3)));
});

test('the log date filter follows Cairo days and ignores hovering', function () {
    DB::table('audit_logs')->delete();
    // 00:30 on the 10th in Cairo is still the 9th in UTC.
    $this->travelTo('2026-03-09 22:30:00');
    AuditLog::activity('login', [], $this->super->id);
    $this->travelBack();

    $this->actingAs($this->super)->withHeader('Purpose', 'prefetch')->get(route('admin.dashboard'))->assertOk();
    expect(AuditLog::where('event', 'visited')->count())->toBe(0);

    $this->flushHeaders()->get(route('admin.audit-logs.index', ['kind' => 'sign_ins', 'from' => '2026-03-10', 'to' => '2026-03-10']))
        ->assertInertia(fn ($page) => $page->loadDeferredProps(fn ($reload) => $reload->has('logs.data', 1)));
});
