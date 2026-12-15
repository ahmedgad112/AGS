<?php

use App\Enums\RoleName;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->accountant = User::factory()->create()->assignRole(RoleName::Accountant->value);
    $this->clientUser = User::factory()->create()->assignRole(RoleName::Client->value);
    $client = Client::create(['type' => 'individual', 'name' => 'Mona', 'registered_on' => '2026-01-01', 'user_id' => $this->clientUser->id]);
    $project = Project::create(['name' => 'Clinic', 'client_id' => $client->id, 'status' => 'new', 'priority' => 'high', 'currency' => 'EGP']);
    $make = fn (string $code): Invoice => Invoice::create(['code' => $code, 'project_id' => $project->id, 'amount' => '500', 'currency' => 'EGP', 'issued_on' => '2026-12-01']);
    $this->invoice = $make('INV-1');
    $this->other = $make('INV-2');
    $this->actingAs($this->accountant);
});

/** @param  array<string, mixed>  $overrides */
function words(string $text, array $overrides = []): array
{
    return ['elements' => [['type' => 'text', 'x' => 10, 'y' => 20, 'w' => 300, 'text' => $text, 'font' => 'Amiri', 'size' => 20,
        'color' => '#112233', 'bold' => true, 'italic' => false, 'align' => 'center', ...$overrides]]];
}

test('a saved design is what the invoice shows, to staff and then to the client', function () {
    $this->put(route('admin.invoices.design.update', $this->invoice), words('My own words {amount}'))->assertSessionHasNoErrors();

    $this->get(route('admin.invoices.print', $this->invoice))->assertInertia(fn ($page) => $page
        ->where('design.elements.0.text', 'My own words {amount}')->where('values.amount', '500.00 EGP')->where('values.client', 'Mona'));
    $this->get(route('admin.invoices.print', $this->other))->assertInertia(fn ($page) => $page
        ->where('design.elements', fn ($elements) => count($elements) > 5));

    $this->put(route('admin.invoices.publish', $this->invoice), ['publish' => true]);
    $this->actingAs($this->clientUser)->get(route('portal.invoices.print', $this->invoice))
        ->assertInertia(fn ($page) => $page->where('design.elements.0.text', 'My own words {amount}')->where('readonly', true));
});

test('a design saved as the default is used by invoices without their own, and publishing keeps it', function () {
    $this->put(route('admin.invoices.design.update', $this->other), [...words('Company paper'), 'as_default' => true])->assertSessionHasNoErrors();
    $this->put(route('admin.invoices.publish', $this->invoice), ['publish' => true]);

    // Changing the default later leaves the published invoice as it was sent.
    $this->put(route('admin.invoices.design.update', $this->other), [...words('New paper'), 'as_default' => true]);
    $this->get(route('admin.invoices.print', $this->invoice))->assertInertia(fn ($page) => $page->where('design.elements.0.text', 'Company paper'));

    $this->delete(route('admin.invoices.design.reset', $this->invoice))->assertSessionHasNoErrors();
    $this->get(route('admin.invoices.print', $this->invoice))->assertInertia(fn ($page) => $page->where('design.elements.0.text', 'New paper'));
});

test('unknown fonts, colours and shapes are refused', function () {
    $url = route('admin.invoices.design.update', $this->invoice);

    $this->put($url, words('x', ['font' => 'Comic', 'color' => 'red;position:fixed', 'type' => 'script']))
        ->assertSessionHasErrors(['elements.0.font', 'elements.0.color', 'elements.0.type']);
});

test('designing needs the invoice permission', function () {
    $this->actingAs($this->clientUser)->put(route('admin.invoices.design.update', $this->invoice), words('x'))->assertForbidden();
    $viewer = User::factory()->create()->givePermissionTo('admin.access', 'invoices.view');
    $this->actingAs($viewer)->get(route('admin.invoices.design.edit', $this->invoice))->assertForbidden();
});

test('the chosen paper style is kept with the design', function () {
    $url = route('admin.invoices.design.update', $this->invoice);

    $this->put($url, [...words('x'), 'style' => 'neon'])->assertSessionHasErrors('style');
    $this->put($url, [...words('x'), 'style' => 'classic'])->assertSessionHasNoErrors();
    $this->get(route('admin.invoices.print', $this->invoice))->assertInertia(fn ($page) => $page->where('design.style', 'classic'));
});

test('a hidden piece is kept in the design, not deleted', function () {
    $this->put(route('admin.invoices.design.update', $this->invoice), words('Secret line', ['hidden' => true]))
        ->assertSessionHasNoErrors();

    expect($this->invoice->fresh()->design['elements'][0])->text->toBe('Secret line')->hidden->toBeTrue();
});

test('words can carry an invoice figure beside them', function () {
    $url = route('admin.invoices.design.update', $this->invoice);

    $this->put($url, words('Total:', ['value' => 'password']))->assertSessionHasErrors('elements.0.value');
    $this->put($url, words('Total:', ['value' => 'amount']))->assertSessionHasNoErrors();
    expect($this->invoice->fresh()->design['elements'][0]['value'])->toBe('amount');
});
