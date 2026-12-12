<?php

use App\Enums\Permission;
use App\Enums\RoleName;
use App\Models\Faq;
use App\Models\PortfolioProject;
use App\Models\Role;
use App\Models\Service;
use App\Models\Technology;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('public');
    $this->admin = User::factory()->create()->assignRole(RoleName::Admin->value);
});

test('an existing Admin role receives permissions added later', function () {
    Role::findByName(RoleName::Admin->value)->syncPermissions([Permission::AdminAccess->value]);

    $this->seed(RolePermissionSeeder::class);

    expect(Role::findByName(RoleName::Admin->value)->hasPermissionTo(Permission::ContentView->value))->toBeTrue();
});

test('seeding content twice keeps edits and invents no testimonials or projects', function () {
    $this->seed(ContentSeeder::class);
    Service::first()->update(['name_en' => 'Edited']);
    $this->seed(ContentSeeder::class);

    expect(Service::count())->toBe(14)->and(Technology::count())->toBe(17)
        ->and(Service::first()->name_en)->toBe('Edited')
        ->and(PortfolioProject::count())->toBe(0);
});

test('every content type has working list and form screens', function (string $type) {
    $this->seed(ContentSeeder::class);

    $this->actingAs($this->admin)->get(route('admin.content.index', $type))->assertOk();
    $this->get(route('admin.content.create', $type))->assertOk();
})->with([
    'services', 'portfolio', 'categories', 'technologies', 'testimonials',
    'faqs', 'team', 'achievements', 'sections', 'pages',
]);

test('a record can be created, updated and deleted', function () {
    $payload = ['question_en' => 'How long?', 'question_ar' => 'كم المدة؟', 'answer_en' => 'It depends.', 'answer_ar' => 'حسب المشروع.', 'sort_order' => 1, 'is_published' => true];

    $this->actingAs($this->admin)->post(route('admin.content.store', 'faqs'), $payload)->assertSessionHasNoErrors();
    $faq = Faq::sole();

    $this->put(route('admin.content.update', ['faqs', $faq->id]), [...$payload, 'question_en' => 'Changed'])
        ->assertSessionHasNoErrors();
    expect($faq->refresh()->question_en)->toBe('Changed');

    $this->delete(route('admin.content.destroy', ['faqs', $faq->id]))->assertSessionHasNoErrors();
    expect(Faq::count())->toBe(0);
});

test('a portfolio entry stores its slug, images and technologies', function () {
    $technology = Technology::create(['name' => 'Laravel']);

    $this->actingAs($this->admin)->post(route('admin.content.store', 'portfolio'), [
        'title_en' => 'Clinic System', 'title_ar' => 'نظام عيادة', 'sort_order' => 0, 'is_published' => true,
        'features_en' => "Booking\n\nBilling", 'technologies' => [$technology->id],
        'media_id' => UploadedFile::fake()->image('cover.jpg'),
        'images' => [UploadedFile::fake()->image('one.png'), UploadedFile::fake()->image('two.png')],
    ])->assertSessionHasNoErrors();

    $project = PortfolioProject::sole();
    expect($project->slug)->toBe('clinic-system')
        ->and($project->features_en)->toBe(['Booking', 'Billing'])
        ->and($project->technologies)->toHaveCount(1)
        ->and($project->images)->toHaveCount(2)
        ->and($project->media)->not->toBeNull();
});

test('publishing needs its own permission', function () {
    $role = Role::create(['name' => 'Writer']);
    $role->givePermissionTo([Permission::AdminAccess->value, Permission::ContentView->value, Permission::ContentCreate->value]);
    $writer = User::factory()->create()->assignRole($role);
    $payload = ['question_en' => 'Q', 'question_ar' => 'س', 'sort_order' => 0];

    $this->actingAs($writer)->post(route('admin.content.store', 'faqs'), [...$payload, 'is_published' => true])
        ->assertSessionHasErrors('is_published');
    $this->post(route('admin.content.store', 'faqs'), [...$payload, 'is_published' => false])->assertSessionHasNoErrors();
});

test('staff without content access are refused', function () {
    $developer = User::factory()->create()->assignRole(RoleName::Developer->value);

    $this->actingAs($developer)->get(route('admin.content.index', 'services'))->assertForbidden();
    $this->post(route('admin.content.store', 'services'), [])->assertForbidden();
    $this->actingAs($this->admin)->get(route('admin.content.index', 'users'))->assertNotFound();
});
