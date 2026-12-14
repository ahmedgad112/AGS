<?php

use App\Enums\RoleName;
use App\Models\Client;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo('2026-12-14 12:00:00');
    $this->accountant = User::factory()->create()->assignRole(RoleName::Accountant->value);
    $this->admin = User::factory()->create()->assignRole(RoleName::Admin->value);
    $this->pm = User::factory()->create()->assignRole(RoleName::ProjectManager->value);
    $this->client = Client::create(['type' => 'individual', 'name' => 'C', 'registered_on' => '2026-01-01']);
    $this->actingAs($this->admin);
});

/** @param  array<string, mixed>  $overrides */
function quoteData(array $overrides = []): array
{
    return [
        'client_id' => test()->client->id, 'title' => 'Clinic site', 'currency' => 'EGP',
        'valid_until' => '2026-12-31', 'notes' => 'Half up front',
        'items' => [
            ['description' => 'Design', 'quantity' => '1', 'unit_price' => '10000'],
            ['description' => 'Pages', 'quantity' => '2.5', 'unit_price' => '333.33'],
        ],
        ...$overrides,
    ];
}

function makeQuote(array $overrides = []): Quotation
{
    test()->post(route('admin.quotations.store'), quoteData($overrides))->assertSessionHasNoErrors();

    return Quotation::latest('id')->first();
}

function move(Quotation $quotation, string $action, array $data = []): TestResponse
{
    return test()->put(route("admin.quotations.{$action}", $quotation), $data);
}

test('a quotation gets a code and a total from its lines, rounded to the cent', function () {
    $quotation = makeQuote();

    expect($quotation->code)->toBe(sprintf('QUO-%05d', $quotation->id))->and($quotation->total)->toBe('10833.33')
        ->and($quotation->state())->toBe('draft')
        ->and($quotation->items()->pluck('total')->all())->toBe(['10000.00', '833.33']);
});

test('a quotation needs at least one complete line', function () {
    $this->post(route('admin.quotations.store'), quoteData(['items' => []]))->assertSessionHasErrors('items');
    $this->post(route('admin.quotations.store'), quoteData(['items' => [['description' => '', 'quantity' => '0', 'unit_price' => '-1']]]))
        ->assertSessionHasErrors(['items.0.description', 'items.0.quantity', 'items.0.unit_price']);
});

test('only a draft can be edited or sent', function () {
    $quotation = makeQuote();
    $one = [['description' => 'All', 'quantity' => '1', 'unit_price' => '500']];

    $this->put(route('admin.quotations.update', $quotation), quoteData(['items' => $one]))->assertSessionHasNoErrors();
    expect($quotation->fresh())->total->toBe('500.00');
    move($quotation, 'send')->assertSessionHasNoErrors();

    $this->put(route('admin.quotations.update', $quotation), quoteData())->assertSessionHasErrors('status');
    $this->get(route('admin.quotations.edit', $quotation))->assertNotFound();
    move($quotation, 'send')->assertSessionHasErrors('status');
    expect($quotation->fresh())->total->toBe('500.00');
});

test('it is accepted or rejected only once sent, and not after it expires', function () {
    $quotation = makeQuote(['valid_until' => '2026-12-20']);
    move($quotation, 'accept')->assertSessionHasErrors('status');
    move($quotation, 'send');

    $this->travelTo('2026-12-21 12:00:00');
    expect($quotation->fresh()->state())->toBe('expired');
    move($quotation, 'accept')->assertSessionHasErrors('status');
    $this->get(route('admin.quotations.index', ['status' => 'expired']))
        ->assertInertia(fn ($page) => $page->has('quotations.data', 1));
    $this->get(route('admin.quotations.index', ['status' => 'sent']))
        ->assertInertia(fn ($page) => $page->has('quotations.data', 0));
    move($quotation, 'reject')->assertSessionHasNoErrors();
    expect($quotation->fresh()->state())->toBe('rejected');
});

test('cancelling needs a reason and an accepted quotation stays', function () {
    $quotation = makeQuote();
    move($quotation, 'cancel')->assertSessionHasErrors('reason');
    move($quotation, 'send');
    move($quotation, 'accept')->assertSessionHasNoErrors();
    move($quotation, 'cancel', ['reason' => 'x'])->assertSessionHasErrors('status');
    expect($quotation->fresh()->state())->toBe('accepted');
});

test('an accepted quotation becomes one project with its value', function () {
    $quotation = makeQuote();
    $url = route('admin.quotations.convert', $quotation);
    $this->post($url)->assertSessionHasErrors('status');
    move($quotation, 'send');
    move($quotation, 'accept');

    $this->post($url)->assertSessionHasNoErrors();
    $project = Project::sole();
    expect($project)->name->toBe('Clinic site')->contract_value->toBe('10833.33')->currency->toBe('EGP')
        ->client_id->toBe($this->client->id)->code->not->toBeNull()
        ->and($quotation->fresh()->project_id)->toBe($project->id);

    $this->post($url)->assertSessionHasErrors('status');
    expect(Project::count())->toBe(1);
});

test('the printed quotation shows its lines and the client', function () {
    $quotation = makeQuote();

    $this->get(route('admin.quotations.print', $quotation))->assertInertia(fn ($page) => $page
        ->component('admin/quotations/Print')->has('items', 2)->where('client.name', 'C')
        ->where('quotation.total', '10833.33'));
});

test('quotations need their permission, and converting also needs projects', function () {
    $quotation = makeQuote();
    move($quotation, 'send');
    move($quotation, 'accept');

    $this->actingAs($this->pm)->get(route('admin.quotations.index'))->assertForbidden();
    $this->post(route('admin.quotations.store'), quoteData())->assertForbidden();
    // The accountant manages quotations but does not create projects.
    $this->actingAs($this->accountant)->post(route('admin.quotations.convert', $quotation))->assertForbidden();
    $this->get(route('admin.quotations.show', $quotation))->assertOk();
});
