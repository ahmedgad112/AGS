<?php

use App\Enums\RoleName;
use App\Mail\AdminMessage;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole(RoleName::Admin->value);
    $this->target = User::factory()->unverified()->create(['name' => 'Mona', 'password' => 'the-old-one'])
        ->assignRole(RoleName::Client->value);
    $this->actingAs($this->admin);
});

test('the page offers the account template and the client’s own papers', function () {
    $client = Client::create(['type' => 'individual', 'name' => 'C', 'registered_on' => '2026-01-01', 'user_id' => $this->target->id]);
    $project = Project::create(['name' => 'Clinic', 'client_id' => $client->id, 'status' => 'new', 'priority' => 'high', 'currency' => 'EGP']);
    $invoice = Invoice::create(['code' => 'INV-00001', 'project_id' => $project->id, 'amount' => '500', 'currency' => 'EGP', 'issued_on' => '2026-12-01', 'published_at' => now()]);

    $this->get(route('admin.users.email.create', $this->target))->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/users/Email')
            ->where('templates', function ($templates) use ($invoice) {
                $templates = collect($templates);

                return $templates->firstWhere('key', 'account') !== null
                    && str_contains($templates->firstWhere('key', "invoice-{$invoice->id}")['body'], 'INV-00001');
            }));
});

test('sending account details sets a new password and puts it only in the email', function () {
    Mail::fake();

    $this->post(route('admin.users.email.store', $this->target), [
        'subject' => 'Your account', 'body' => "Hello {name}\nEmail: {email}\nPassword: {password}",
    ])->assertSessionHasNoErrors();

    $sent = null;
    Mail::assertSent(AdminMessage::class, function (AdminMessage $mail) use (&$sent) {
        $sent = $mail;

        return $mail->hasTo($this->target->email);
    });
    preg_match('/Password: (\S+)/', $sent->body, $match);

    expect($sent->body)->toContain('Hello Mona', $this->target->email)->not->toContain('{')
        ->and(Hash::check($match[1], $this->target->fresh()->password))->toBeTrue()
        ->and($this->target->fresh()->email_verified_at)->not->toBeNull();
});

test('a message without a password leaves the account as it was', function () {
    Mail::fake();

    $this->post(route('admin.users.email.store', $this->target), ['subject' => 'Hi', 'body' => 'News for {name}'])
        ->assertSessionHasNoErrors();

    Mail::assertSent(AdminMessage::class);
    expect(Hash::check('the-old-one', $this->target->fresh()->password))->toBeTrue();
});

test('the password stays if the email cannot be sent', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('mail server down'));

    $this->post(route('admin.users.email.store', $this->target), ['subject' => 'x', 'body' => '{password}'])
        ->assertSessionHasErrors('body');

    expect(Hash::check('the-old-one', $this->target->fresh()->password))->toBeTrue();
});

test('only someone who may manage the account can email it', function () {
    Mail::fake();
    $data = ['subject' => 'x', 'body' => '{password}'];
    $super = User::factory()->create()->assignRole(RoleName::SuperAdmin->value);
    $pm = User::factory()->create()->assignRole(RoleName::ProjectManager->value);

    $this->post(route('admin.users.email.store', $super), $data)->assertForbidden();
    $this->post(route('admin.users.email.store', $this->admin), $data)->assertSessionHasErrors('body');
    $this->actingAs($pm)->post(route('admin.users.email.store', $this->target), $data)->assertForbidden();
    Mail::assertNothingSent();
});

test('a super admin signs in as a client from the client page, even before they confirm their email', function () {
    $super = User::factory()->create()->assignRole(RoleName::SuperAdmin->value);
    $client = Client::create(['type' => 'individual', 'name' => 'C', 'registered_on' => '2026-01-01', 'user_id' => $this->target->id]);

    $this->actingAs($super)->get(route('admin.clients.index'))->assertInertia(fn ($page) => $page
        ->where('can_login_as', true));
    $this->post(route('admin.users.impersonate', $this->target))->assertRedirect(route('dashboard'));
    $this->get(route('dashboard'))->assertOk()->assertInertia(fn ($page) => $page->component('portal/Home'));
});

test('a super admin opens the portal of a client who has no account, and leaves it', function () {
    $super = User::factory()->create()->assignRole(RoleName::SuperAdmin->value);
    $client = Client::create(['type' => 'individual', 'name' => 'No account', 'registered_on' => '2026-01-01']);
    Project::create(['name' => 'Clinic', 'client_id' => $client->id, 'status' => 'new', 'priority' => 'high', 'currency' => 'EGP']);

    $this->post(route('admin.clients.preview', $client))->assertForbidden();
    $this->actingAs($super)->post(route('admin.clients.preview', $client))->assertRedirect(route('dashboard'));
    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->component('portal/Home')
        ->where('previewing', 'No account')->has('projects', 1));
    $this->post(route('portal.leave'))->assertRedirect(route('admin.clients.index'));
    $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
});

test('every email that goes out is listed, without its text', function () {
    $this->post(route('admin.users.email.store', $this->target), ['subject' => 'Your account', 'body' => '{password}'])
        ->assertSessionHasNoErrors();

    $this->get(route('admin.emails.index'))->assertOk()->assertInertia(fn ($page) => $page->component('admin/Emails')
        ->has('logs.data', 1)->where('logs.data.0.to', $this->target->email)
        ->where('logs.data.0.subject', 'Your account')->where('logs.data.0.status', 'sent')->missing('logs.data.0.body'));
    $pm = User::factory()->create()->assignRole(RoleName::ProjectManager->value);
    $this->actingAs($pm)->get(route('admin.emails.index'))->assertForbidden();
});

test('a password we made is sent again as it is, until they change it', function () {
    Mail::fake();
    $data = ['subject' => 'x', 'body' => 'P:{password}'];
    $url = route('admin.users.email.store', $this->target);

    $this->post($url, $data);
    $first = $this->target->fresh()->issued_password;
    $this->post($url, $data);

    Mail::assertSent(AdminMessage::class, fn (AdminMessage $mail) => $mail->body === "P:{$first}");
    Mail::assertSentCount(2);
    expect($first)->not->toBeNull()->and(Hash::check($first, $this->target->fresh()->password))->toBeTrue()
        // Encrypted in the database and never in the audit log.
        ->and(DB::table('users')->where('id', $this->target->id)->value('issued_password'))->not->toContain($first)
        ->and(AuditLog::get()->toJson())->not->toContain($first);

    $this->target->fresh()->update(['password' => 'their-own-choice']);
    expect($this->target->fresh()->issued_password)->toBeNull();
});

test('a password they chose is never replaced', function () {
    Mail::fake();
    $this->target->forceFill(['email_verified_at' => now()])->save();

    $this->post(route('admin.users.email.store', $this->target), ['subject' => 'x', 'body' => 'P:{password}'])
        ->assertSessionHasNoErrors();

    Mail::assertSent(AdminMessage::class, fn (AdminMessage $mail) => str_contains($mail->body, route('password.request')));
    expect(Hash::check('the-old-one', $this->target->fresh()->password))->toBeTrue()
        ->and($this->target->fresh()->issued_password)->toBeNull();
});
