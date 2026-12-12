<?php

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Media;
use App\Models\User;
use App\Services\SettingsService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('public');
    $this->admin = User::factory()->create()->assignRole(RoleName::Admin->value);
});

function settingsPayload(array $overrides = []): array
{
    return [
        'company_name_en' => 'AGSync DEVELOPMENT',
        'company_name_ar' => 'إيه جي سينك',
        'email' => 'hello@example.com',
        'default_currency' => 'EGP',
        ...$overrides,
    ];
}

test('settings are saved', function () {
    $this->actingAs($this->admin)->put(route('admin.settings.update'), settingsPayload())
        ->assertSessionHasNoErrors();

    expect(app(SettingsService::class)->get('email'))->toBe('hello@example.com');
    $this->get(route('admin.settings.edit'))->assertOk();
});

test('staff without the permission cannot change settings', function () {
    $staff = User::factory()->create()->assignRole(RoleName::Developer->value);

    $this->actingAs($staff)->put(route('admin.settings.update'), settingsPayload())->assertForbidden();
});

test('an uploaded logo is stored as webp with a thumbnail and replaces the old one', function () {
    $this->actingAs($this->admin)->put(route('admin.settings.update'), settingsPayload([
        'logo' => UploadedFile::fake()->image('logo.png', 800, 800),
    ]))->assertSessionHasNoErrors();
    $first = Media::sole();

    expect($first->path)->toEndWith('.webp')->not->toContain('logo.png');
    Storage::disk('public')->assertExists([$first->path, $first->thumbnail_path]);

    $this->put(route('admin.settings.update'), settingsPayload([
        'logo' => UploadedFile::fake()->image('other.jpg', 300, 300),
    ]))->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing([$first->path, $first->thumbnail_path]);
    expect(Media::count())->toBe(1);
});

test('files that are not images or are too large are refused', function (Closure $file) {
    $this->actingAs($this->admin)->put(route('admin.settings.update'), settingsPayload(['logo' => $file()]))
        ->assertSessionHasErrors('logo');

    expect(Media::count())->toBe(0);
})->with([
    'script renamed to png' => [fn () => UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;')],
    'oversized image' => [fn () => UploadedFile::fake()->image('big.png', 100, 100)->size(5000)],
]);

test('changes are audited without secrets', function () {
    $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'Aud', 'email' => 'aud@example.com', 'roles' => [RoleName::Developer->value], 'is_active' => true,
    ]);

    $logs = AuditLog::all();

    expect($logs->where('event', 'created')->where('auditable_type', User::class)->last()?->user_id)->toBe($this->admin->id)
        ->and($logs->where('event', 'roles_changed'))->not->toBeEmpty()
        ->and($logs->toJson())->not->toContain('password')->not->toContain('two_factor_secret')->not->toContain('two_factor_recovery_codes')->not->toContain('remember_token');

    $this->get(route('admin.audit-logs.index'))->assertOk();
});
