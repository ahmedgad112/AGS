<?php

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
    Notification::fake();
    $this->admin = User::factory()->create()->assignRole(RoleName::Admin->value);
    $this->developer = User::factory()->create()->assignRole(RoleName::Developer->value);
});

function clientPayload(array $overrides = []): array
{
    return [
        'type' => 'company', 'name' => 'Mona Ali', 'company' => 'Nile Co', 'email' => 'Mona@Example.com',
        'phone' => '+20 100 000 0000', 'status' => 'active', 'source' => 'referral', 'registered_on' => '2026-12-01',
        'notes' => 'Prefers calls',
        ...$overrides,
    ];
}

function makeClient(object $test, array $overrides = []): Client
{
    $test->actingAs($test->admin)->post(route('admin.clients.store'), clientPayload($overrides))->assertSessionHasNoErrors();

    return Client::latest('id')->first();
}

test('a client gets a code and a lowercase unique email', function () {
    $client = makeClient($this);

    expect($client->code)->toBe(sprintf('CLI-%05d', $client->id))->and($client->email)->toBe('mona@example.com');
    $this->post(route('admin.clients.store'), clientPayload(['email' => 'MONA@example.com']))->assertSessionHasErrors('email');
});

test('staff without the permission cannot reach clients', function () {
    $client = makeClient($this);

    foreach (['admin.clients.index', 'admin.clients.create', 'admin.clients.export'] as $route) {
        $this->actingAs($this->developer)->get(route($route))->assertForbidden();
    }

    $this->get(route('admin.clients.show', $client))->assertForbidden();
    $this->post(route('admin.clients.invite', $client))->assertForbidden();
});

test('clients can be searched, filtered, archived and restored', function () {
    $client = makeClient($this);
    makeClient($this, ['email' => 'other@example.com', 'name' => 'Other', 'company' => null, 'type' => 'individual']);

    $this->get(route('admin.clients.index', ['search' => 'Nile']))
        ->assertInertia(fn ($page) => $page->has('clients.data', 1));
    $this->get(route('admin.clients.index', ['type' => 'individual']))
        ->assertInertia(fn ($page) => $page->has('clients.data', 1));

    $this->delete(route('admin.clients.destroy', $client))->assertSessionHasNoErrors();
    $this->get(route('admin.clients.index', ['archived' => 1]))->assertInertia(fn ($page) => $page->has('clients.data', 1));
    $this->put(route('admin.clients.restore', $client))->assertSessionHasNoErrors();
    expect($client->fresh()->trashed())->toBeFalse();
});

test('inviting a client creates a portal account once, and archiving disables it', function () {
    $client = makeClient($this);

    $this->post(route('admin.clients.invite', $client))->assertSessionHasNoErrors();
    $account = $client->fresh()->user;

    expect($account->email)->toBe('mona@example.com')
        ->and($account->hasRole(RoleName::Client->value))->toBeTrue()
        ->and($account->isStaff())->toBeFalse();
    Notification::assertSentTo($account, ResetPassword::class);

    $this->post(route('admin.clients.invite', $client))->assertSessionHasNoErrors();
    expect(User::where('email', 'mona@example.com')->count())->toBe(1);

    $this->delete(route('admin.clients.destroy', $client));
    expect($account->fresh()->is_active)->toBeFalse();
});

test('an invitation never takes over an existing account', function () {
    $client = makeClient($this, ['email' => $this->developer->email]);

    $this->post(route('admin.clients.invite', $client))->assertSessionHasErrors('invite');

    expect($client->fresh()->user_id)->toBeNull()
        ->and($this->developer->fresh()->hasRole(RoleName::Client->value))->toBeFalse();
});

test('the avatar and documents are private and need permission', function () {
    $client = makeClient($this, ['avatar' => UploadedFile::fake()->image('me.jpg')]);
    $this->post(route('admin.clients.documents.store', $client), [
        'document' => UploadedFile::fake()->createWithContent('id.pdf', "%PDF-1.4\n%id"),
    ])->assertSessionHasNoErrors();

    $document = $client->attachments()->sole();
    Storage::disk('local')->assertExists([$client->fresh()->avatar_path, $document->path]);

    $urls = [route('admin.clients.avatar', $client), route('admin.clients.documents.download', [$client, $document])];
    $other = makeClient($this, ['email' => 'second@example.com']);
    $this->get(route('admin.clients.documents.download', [$other, $document]))->assertNotFound();

    foreach ($urls as $url) {
        $this->actingAs($this->admin)->get($url)->assertOk();
        $this->actingAs($this->developer)->get($url)->assertForbidden();
    }
});

test('communications are recorded on the client timeline', function () {
    $client = makeClient($this);

    $this->post(route('admin.clients.communications.store', $client), [
        'type' => 'call', 'summary' => 'Discussed scope', 'occurred_at' => '2026-12-10 10:00',
    ])->assertSessionHasNoErrors();

    $this->get(route('admin.clients.show', $client))->assertInertia(fn ($page) => $page
        ->has('communications', 1)
        ->has('activity'));
    expect(AuditLog::where('auditable_type', Client::class)->exists())->toBeTrue();
});

test('the export is a spreadsheet in which nothing is a formula', function () {
    makeClient($this, ['name' => '=HYPERLINK("http://evil.example")']);

    $response = $this->get(route('admin.clients.export'))->assertOk()->assertDownload();

    // Read the file itself: a spreadsheet program only evaluates cells stored as <f> formulas.
    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();

    expect($sheet)->toContain('=HYPERLINK')->not->toContain('<f>')
        ->and(substr_count($sheet, '<row '))->toBe(2);
});

test('a client account cannot delete itself', function () {
    $client = makeClient($this);
    $this->post(route('admin.clients.invite', $client));
    $account = $client->fresh()->user;
    $account->forceFill(['password' => 'password', 'email_verified_at' => now()])->save();

    $this->actingAs($account)->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors('password');
});

test('a new client email moves the portal login, unless another account holds it', function () {
    $client = makeClient($this);
    $this->post(route('admin.clients.invite', $client));
    $account = $client->fresh()->user;
    $account->forceFill(['email_verified_at' => now()])->save();

    $this->put(route('admin.clients.update', $client), clientPayload(['email' => 'new@example.com']))
        ->assertSessionHasNoErrors();
    expect($account->fresh())->email->toBe('new@example.com')->email_verified_at->toBeNull();

    $this->put(route('admin.clients.update', $client), clientPayload(['email' => $this->developer->email]))
        ->assertSessionHasErrors('email');
    expect($client->fresh()->email)->toBe('new@example.com')
        ->and($account->fresh()->email)->toBe('new@example.com');
});

test('a client can be saved without an email or a company name', function () {
    $first = makeClient($this, ['email' => '', 'company' => '']);
    $second = makeClient($this, ['email' => null]);

    expect($first->email)->toBeNull()->and($second->email)->toBeNull();

    $this->post(route('admin.clients.invite', $first))->assertSessionHasErrors('invite');
    $this->get(route('admin.clients.export'))->assertOk();
    expect($first->fresh()->user_id)->toBeNull();
});

test('a client with a portal account keeps an email', function () {
    $client = makeClient($this);
    $this->post(route('admin.clients.invite', $client))->assertSessionHasNoErrors();

    $this->put(route('admin.clients.update', $client), clientPayload(['email' => '']))->assertSessionHasErrors('email');
});

test('only type, status, source, name and phone are required', function () {
    $this->actingAs($this->admin)->post(route('admin.clients.store'), [])
        ->assertSessionHasErrors(['type', 'status', 'source', 'name', 'phone'])
        ->assertSessionDoesntHaveErrors(['company', 'email', 'registered_on']);

    $this->post(route('admin.clients.store'), [
        'type' => 'company', 'status' => 'active', 'source' => 'direct', 'name' => 'Ali', 'phone' => '0100',
    ])->assertSessionHasNoErrors();

    expect(Client::latest('id')->first()->registered_on->toDateString())->toBe(now()->toDateString());
});
