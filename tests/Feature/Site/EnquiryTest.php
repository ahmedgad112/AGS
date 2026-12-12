<?php

use App\Enums\RoleName;
use App\Models\Attachment;
use App\Models\ContactMessage;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\NewEnquiry;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
    Notification::fake();
    $this->admin = User::factory()->create()->assignRole(RoleName::Admin->value);
    $this->developer = User::factory()->create()->assignRole(RoleName::Developer->value);
});

/** A submission made by a person: the form was opened a while ago. */
function leadPayload(array $overrides = []): array
{
    return [
        'name' => 'Visitor', 'email' => 'visitor@example.com', 'phone' => '+20 100 000 0000',
        'description' => 'We need a system.', 'preferred_contact' => 'email',
        'started' => Crypt::encryptString((string) now()->subMinute()->timestamp),
        ...$overrides,
    ];
}

test('a project request is saved and only the right people are told', function () {
    $this->post(route('site.request.store'), leadPayload())->assertSessionHasNoErrors()->assertRedirect(route('site.request'));

    expect(Lead::sole()->status->value)->toBe('new');
    Notification::assertSentTo($this->admin, NewEnquiry::class);
    Notification::assertNotSentTo($this->developer, NewEnquiry::class);
});

test('a contact message is saved', function () {
    $this->post(route('site.contact.store'), [
        'name' => 'V', 'email' => 'v@example.com', 'subject' => 'Hi', 'message' => 'Hello',
        'started' => Crypt::encryptString((string) now()->subMinute()->timestamp),
    ])->assertSessionHasNoErrors();

    expect(ContactMessage::count())->toBe(1);
    Notification::assertSentTo($this->admin, NewEnquiry::class);
});

test('bots are refused', function (Closure $overrides) {
    $this->post(route('site.request.store'), leadPayload($overrides()))->assertSessionHasErrors('form');

    expect(Lead::count())->toBe(0);
})->with([
    'filled the hidden field' => [fn () => ['website' => 'http://spam.example']],
    'submitted instantly' => [fn () => ['started' => Crypt::encryptString((string) now()->timestamp)]],
    'forged the timestamp' => [fn () => ['started' => '1']],
]);

test('submissions are rate limited', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('site.request.store'), leadPayload())->assertSessionHasNoErrors();
    }

    $this->post(route('site.request.store'), leadPayload())->assertTooManyRequests();
});

test('attachments are private, renamed and downloadable only by permitted staff', function () {
    $this->post(route('site.request.store'), leadPayload([
        'attachments' => [UploadedFile::fake()->createWithContent('brief.pdf', "%PDF-1.4\n%brief")],
    ]))->assertSessionHasNoErrors();

    $attachment = Attachment::sole();
    expect($attachment->path)->not->toContain('brief')->and($attachment->original_name)->toBe('brief.pdf');
    Storage::disk('local')->assertExists($attachment->path);
    Storage::disk('public')->assertMissing($attachment->path);

    $url = route('admin.attachments.download', $attachment);
    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($this->developer)->get($url)->assertForbidden();
    $this->actingAs($this->admin)->get($url)->assertOk()->assertDownload('brief.pdf');
});

test('dangerous files are refused', function (string $name, string $content) {
    // A real file, not a fake: fakes report the type their name suggests, never the content's.
    $path = tempnam(sys_get_temp_dir(), 'upload');
    file_put_contents($path, $content);

    $this->post(route('site.request.store'), leadPayload([
        'attachments' => [new UploadedFile($path, $name, test: true)],
    ]))->assertSessionHasErrors('attachments.0');

    expect(Lead::count())->toBe(0);
})->with([
    'script posing as a pdf' => ['invoice.pdf', '<?php system($_GET["c"]);'],
    'executable script' => ['shell.php', '<?php echo 1;'],
]);

test('the inbox is for permitted staff and a lead status can change', function () {
    $this->post(route('site.request.store'), leadPayload());
    $lead = Lead::sole();

    $this->actingAs($this->developer)->get(route('admin.leads.index'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('admin.leads.index'))->assertOk();
    $this->get(route('admin.leads.show', $lead))->assertOk();
    $this->get(route('admin.messages.index'))->assertOk();

    $this->put(route('admin.leads.update', $lead), ['status' => 'contacted'])->assertSessionHasNoErrors();
    expect($lead->refresh()->status->value)->toBe('contacted');
});

test('form errors are fully Arabic for an Arabic visitor', function () {
    $this->withUnencryptedCookie('locale', 'ar')
        ->post(route('site.request.store'), leadPayload(['description' => '', 'phone' => 'abc']))
        ->assertSessionHasErrors([
            'description' => 'حقل وصف المشروع مطلوب.',
            'phone' => 'صيغة الهاتف غير صحيحة.',
        ]);
});
