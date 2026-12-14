<?php

use App\Enums\RoleName;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo('2026-12-14 12:00:00');
    $this->accountant = User::factory()->create()->assignRole(RoleName::Accountant->value);
    $this->pm = User::factory()->create()->assignRole(RoleName::ProjectManager->value);
    $this->client = Client::create(['type' => 'individual', 'name' => 'C', 'registered_on' => '2026-01-01']);
    $this->other = Client::create(['type' => 'individual', 'name' => 'Other', 'registered_on' => '2026-01-01']);
    $this->actingAs($this->accountant);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function contractData(array $overrides = []): array
{
    return ['client_id' => test()->client->id, 'title' => 'Site agreement', 'body' => "1. Scope\n2. Payment", ...$overrides];
}

function makeContract(array $overrides = []): Contract
{
    test()->post(route('admin.contracts.store'), contractData($overrides))->assertSessionHasNoErrors();

    return Contract::latest('id')->first();
}

test('a contract gets a code and can only link to the same client', function () {
    $contract = makeContract();
    expect($contract->code)->toBe(sprintf('CON-%05d', $contract->id))->and($contract->status->value)->toBe('draft');

    $project = Project::create(['name' => 'Else', 'client_id' => $this->other->id, 'status' => 'new', 'priority' => 'low', 'currency' => 'EGP']);
    $quotation = Quotation::create(['client_id' => $this->other->id, 'title' => 'Q', 'currency' => 'EGP']);

    $this->post(route('admin.contracts.store'), contractData(['project_id' => $project->id, 'quotation_id' => $quotation->id]))
        ->assertSessionHasErrors(['project_id', 'quotation_id']);
    $this->post(route('admin.contracts.store'), contractData(['body' => '']))->assertSessionHasErrors('body');
});

test('only a draft can be edited, and acceptance records who, when, how and from where', function () {
    $contract = makeContract();
    $accept = route('admin.contracts.accept', $contract);
    $acceptance = ['accepted_name' => 'Mona', 'accepted_on' => '2026-12-13', 'accepted_method' => 'signed_paper'];

    $this->put($accept, $acceptance)->assertSessionHasErrors('status');
    $this->put(route('admin.contracts.update', $contract), contractData(['title' => 'New title']))->assertSessionHasNoErrors();
    $this->put(route('admin.contracts.send', $contract))->assertSessionHasNoErrors();
    $this->put(route('admin.contracts.update', $contract), contractData(['title' => 'Changed']))->assertSessionHasErrors('status');
    $this->get(route('admin.contracts.edit', $contract))->assertNotFound();

    $this->put($accept, [...$acceptance, 'accepted_on' => '2026-12-15'])->assertSessionHasErrors('accepted_on');
    $this->put($accept, [])->assertSessionHasErrors(['accepted_name', 'accepted_on', 'accepted_method']);
    $this->put($accept, $acceptance)->assertSessionHasNoErrors();

    expect($contract->fresh())->title->toBe('New title')->accepted_name->toBe('Mona')
        ->accepted_by->toBe($this->accountant->id)->accepted_ip->toBe('127.0.0.1')
        ->status->value->toBe('accepted');
    $this->put($accept, $acceptance)->assertSessionHasErrors('status');
    $this->put(route('admin.contracts.cancel', $contract), ['reason' => 'x'])->assertSessionHasErrors('status');
});

test('a draft or sent contract can be cancelled with a reason', function () {
    $contract = makeContract();
    $url = route('admin.contracts.cancel', $contract);

    $this->put($url)->assertSessionHasErrors('reason');
    $this->put($url, ['reason' => 'Dropped'])->assertSessionHasNoErrors();
    expect($contract->fresh())->status->value->toBe('cancelled')->cancel_reason->toBe('Dropped');
    $this->put(route('admin.contracts.send', $contract))->assertSessionHasErrors('status');
});

test('the list, the page and the paper show the contract', function () {
    $contract = makeContract();

    $this->get(route('admin.contracts.index', ['status' => 'draft']))->assertInertia(fn ($page) => $page
        ->component('admin/contracts/Index')->has('contracts.data', 1));
    $this->get(route('admin.contracts.show', $contract))->assertInertia(fn ($page) => $page
        ->component('admin/contracts/Show')->where('contract.body', '<p>1. Scope</p><p>2. Payment</p>'));
    $this->get(route('admin.contracts.print', $contract))->assertInertia(fn ($page) => $page
        ->component('admin/contracts/Print')->where('client.name', 'C'));
});

test('contracts need their permission', function () {
    $contract = makeContract();

    $this->actingAs($this->pm)->get(route('admin.contracts.index'))->assertForbidden();
    $this->post(route('admin.contracts.store'), contractData())->assertForbidden();

    $viewer = User::factory()->create()->givePermissionTo('admin.access', 'contracts.view');
    $this->actingAs($viewer)->get(route('admin.contracts.show', $contract))->assertOk();
    $this->put(route('admin.contracts.send', $contract))->assertForbidden();
});

test('a contract made elsewhere is uploaded without typing its terms', function () {
    Storage::fake('local');

    $this->post(route('admin.contracts.store'), contractData(['body' => '']))->assertSessionHasErrors('body');
    $contract = makeContract(['body' => '', 'file' => UploadedFile::fake()->create('signed.pdf', 50, 'application/pdf')]);
    $file = $contract->attachments()->sole();

    expect($contract)->body->toBe('')->status->value->toBe('draft');
    $this->get(route('admin.contracts.files.download', [$contract, $file]))->assertDownload('signed.pdf');
    $this->put(route('admin.contracts.update', $contract), contractData(['body' => '']))->assertSessionHasNoErrors();
});

test('an already signed contract is saved as accepted', function () {
    Storage::fake('local');

    $this->post(route('admin.contracts.store'), contractData(['signed_on' => '2026-12-01']))->assertSessionHasErrors('signed_on');
    $contract = makeContract(['body' => '', 'signed_on' => '2026-12-01', 'file' => UploadedFile::fake()->create('a.docx', 10)]);

    expect($contract)->status->value->toBe('accepted')->accepted_name->toBe('C')->accepted_method->toBe('signed_paper')
        ->accepted_by->toBe($this->accountant->id)
        ->and($contract->accepted_on->toDateString())->toBe('2026-12-01');
    // A signed record keeps its files.
    $this->delete(route('admin.contracts.files.destroy', [$contract, $contract->attachments()->sole()]))
        ->assertSessionHasErrors('status');
});

test('files are added to a contract, guarded, and removed only while it is a draft', function () {
    Storage::fake('local');
    $contract = makeContract();
    $other = makeContract();
    $upload = fn (string $name) => $this->post(route('admin.contracts.files.store', $contract), ['file' => UploadedFile::fake()->create($name, 10)]);

    $upload('run.exe')->assertSessionHasErrors('file');
    $upload('annex.pdf')->assertSessionHasNoErrors();
    $file = $contract->attachments()->sole();

    $this->get(route('admin.contracts.files.download', [$other, $file]))->assertNotFound();
    $this->actingAs($this->pm)->get(route('admin.contracts.files.download', [$contract, $file]))->assertForbidden();
    $this->actingAs($this->accountant)->delete(route('admin.contracts.files.destroy', [$contract, $file]))->assertSessionHasNoErrors();
    expect($contract->attachments()->count())->toBe(0);
});

test('a PDF or picture is shown inside the site, and nothing else is', function () {
    Storage::fake('local');
    $contract = makeContract();
    $add = fn (UploadedFile $file) => $this->post(route('admin.contracts.files.store', $contract), ['file' => $file])->assertSessionHasNoErrors();
    $add(UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'));
    $add(UploadedFile::fake()->create('b.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'));
    [$pdf, $word] = $contract->attachments()->orderBy('id')->get()->all();

    $this->get(route('admin.contracts.files.preview', [$contract, $pdf]))->assertOk()
        ->assertHeader('content-disposition', 'inline; filename=a.pdf')
        ->assertHeader('x-content-type-options', 'nosniff');
    $this->get(route('admin.contracts.files.preview', [$contract, $word]))->assertNotFound();
    $this->get(route('admin.contracts.files.preview', [makeContract(), $pdf]))->assertNotFound();
    $this->get(route('admin.contracts.show', $contract))->assertInertia(fn ($page) => $page
        ->where('files.0.preview', 'pdf')->where('files.1.preview', null));
    $this->actingAs($this->pm)->get(route('admin.contracts.files.preview', [$contract, $pdf]))->assertForbidden();
});

test('the new contract form offers ready terms for each kind of work', function () {
    $this->get(route('admin.contracts.create'))->assertInertia(fn ($page) => $page
        ->has('templates', 10)
        ->has('company.logo')
        ->has('companyName')
        ->where('templates', fn ($templates) => collect($templates)->every(
            fn (array $template): bool => str_contains($template['body'], '{client}') && str_contains($template['body'], '<h2>'),
        )));
});

test('contract text is cleaned, so nothing in it can run', function () {
    $contract = makeContract(['body' => '<h2 style="text-align: center">Terms</h2><p style="position: fixed" onclick="x()">Hi<script>alert(1)</script><img src=x onerror=alert(1)></p><div data-page-break="true"></div>']);

    expect($contract->body)->toContain('<h2 style="text-align: center">Terms</h2>', 'data-page-break')
        ->not->toContain('script', 'onclick', 'onerror', 'position', '<img');
    $this->post(route('admin.contracts.store'), contractData(['body' => '<p> </p>']))->assertSessionHasErrors('body');
});

test('contracts with new hires and referral companies need the matching money permission', function () {
    $admin = User::factory()->create()->assignRole(RoleName::Admin->value);
    $partner = Partner::create(['name' => 'Nour', 'default_commission_percent' => '10']);

    $this->actingAs($admin);
    $hire = makeContract(['party_type' => 'employee', 'party_name' => 'Salma', 'client_id' => null]);
    $referral = makeContract(['party_type' => 'partner', 'partner_id' => $partner->id]);
    $this->post(route('admin.contracts.store'), contractData(['party_type' => 'employee']))->assertSessionHasErrors('party_name');

    expect($hire)->client_id->toBeNull()->and($hire->partyName())->toBe('Salma')
        ->and($referral->partyName())->toBe('Nour')->and($referral->client_id)->toBeNull();

    // The accountant sees percentages, not salaries.
    $this->actingAs($this->accountant)->get(route('admin.contracts.show', $referral))->assertOk();
    $this->get(route('admin.contracts.show', $hire))->assertForbidden();
    $this->get(route('admin.contracts.print', $hire))->assertForbidden();
    $this->post(route('admin.contracts.store'), contractData(['party_type' => 'employee', 'party_name' => 'X']))->assertForbidden();
    $this->get(route('admin.contracts.index'))->assertInertia(fn ($page) => $page->has('contracts.data', 1));
});
