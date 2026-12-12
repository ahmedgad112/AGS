<?php

use App\Enums\RoleName;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, ContentSeeder::class]);
});

test('every public page renders for a guest', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['home', 'site.about', 'site.services.index', 'site.portfolio.index', 'site.technologies', 'site.contact', 'site.request']);

test('drafts are hidden from lists and pages, but staff can preview them', function () {
    Service::query()->update(['is_published' => false]);
    $service = Service::first();
    $project = PortfolioProject::create(['slug' => 'secret', 'title_en' => 'Secret', 'is_featured' => true]);
    $page = Page::create(['slug' => 'privacy', 'title_en' => 'Privacy']);

    $this->get(route('site.services.index'))->assertInertia(fn (AssertableInertia $inertia) => $inertia->has('services', 0));
    $this->get(route('home'))->assertInertia(fn (AssertableInertia $inertia) => $inertia->has('projects', 0)->has('site.footer', 0));

    $urls = [route('site.services.show', $service->slug), route('site.portfolio.show', $project->slug), route('site.pages.show', $page->slug)];

    foreach ($urls as $url) {
        $this->get($url)->assertNotFound();
    }

    $admin = User::factory()->create()->assignRole(RoleName::Admin->value);

    foreach ($urls as $url) {
        $this->actingAs($admin)->get($url)->assertOk()->assertInertia(fn (AssertableInertia $inertia) => $inertia->where('preview', true));
    }
});

test('content follows the visitor language and fills the meta tags', function () {
    Service::first()->update(['seo_description_en' => 'Fast websites', 'description_en' => 'Body']);

    $this->get(route('site.services.show', 'web-development'))
        ->assertSee('<meta name="description" content="Fast websites">', false)
        ->assertSee('<title>Web Development - '.config('app.name').'</title>', false);

    $this->withUnencryptedCookie('locale', 'ar')->get(route('site.services.show', 'web-development'))
        ->assertInertia(fn (AssertableInertia $inertia) => $inertia
            ->where('service.name', 'تطوير المواقع')
            ->where('service.description', 'Body'));
});
