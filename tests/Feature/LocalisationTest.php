<?php

use App\Models\User;
use Illuminate\Support\Arr;

test('a signed in user keeps the chosen language and theme', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('preferences.update'), ['locale' => 'ar', 'theme' => 'dark'])
        ->assertSessionHasNoErrors()
        ->assertCookie('locale');

    expect($user->refresh())->locale->toBe('ar')->theme->toBe('dark');
    $this->get(route('profile.edit'))->assertSee('dir="rtl"', false);
});

test('a guest can switch language', function () {
    $this->patch(route('preferences.update'), ['locale' => 'ar'])->assertCookie('locale', 'ar', false);
    $this->withUnencryptedCookie('locale', 'ar')->get(route('login'))->assertSee('lang="ar"', false);
});

test('an unsupported language is rejected and a tampered cookie falls back to English', function () {
    $this->patch(route('preferences.update'), ['locale' => 'fr'])->assertSessionHasErrors('locale');
    $this->withUnencryptedCookie('locale', '../../x')->get(route('login'))->assertOk()->assertSee('lang="en"', false);
});

test('both languages define the same keys', function (string $en, string $ar) {
    $load = fn (string $path): array => str_ends_with($path, '.json')
        ? json_decode(file_get_contents(base_path($path)), true, flags: JSON_THROW_ON_ERROR)
        : require base_path($path);

    expect(array_keys(Arr::dot($load($ar))))->toEqualCanonicalizing(array_keys(Arr::dot($load($en))));
})->with([
    ['resources/js/i18n/en.json', 'resources/js/i18n/ar.json'],
    ['lang/en/messages.php', 'lang/ar/messages.php'],
    ['lang/en/auth.php', 'lang/ar/auth.php'],
]);

test('a missing page keeps the visitor\'s language and theme', function () {
    $this->withUnencryptedCookie('locale', 'ar')
        ->withUnencryptedCookie('appearance', 'light')
        ->get('/no-such-page')
        ->assertNotFound()
        ->assertSee('dir="rtl"', false)
        ->assertSee('data-theme="light"', false);
});
