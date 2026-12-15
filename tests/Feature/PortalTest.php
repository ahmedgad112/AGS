<?php

use App\Enums\RoleName;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(RolePermissionSeeder::class);
    $this->mine = portalClient('Mine');
    $this->other = portalClient('Other');
    $this->actingAs($this->mine->user);
});

/** A client with an account and one of everything, including things they must not see. */
function portalClient(string $name): Client
{
    $user = User::factory()->create()->assignRole(RoleName::Client->value);
    $client = Client::create(['type' => 'individual', 'name' => $name, 'registered_on' => '2026-01-01', 'user_id' => $user->id]);
    $partner = Partner::create(['name' => "Secret partner {$name}", 'default_commission_percent' => '10']);
    $project = Project::create([
        'name' => "{$name} site", 'client_id' => $client->id, 'status' => 'new', 'priority' => 'high', 'currency' => 'EGP',
        'contract_value' => '1000.00', 'internal_cost' => '7.77', 'internal_notes' => 'Secret note', 'client_notes' => 'Hello client',
        'partner_id' => $partner->id, 'partner_commission_percent' => '10',
    ]);
    $project->milestones()->create(['title' => 'Shown step', 'weight' => 1, 'client_visible' => true]);
    $project->milestones()->create(['title' => 'Secret step', 'weight' => 1, 'client_visible' => false]);
    $project->updates()->create(['title' => 'Secret update', 'body' => 'x', 'client_visible' => false]);
    $project->attachments()->create(['path' => "hidden-{$name}", 'original_name' => 'secret.pdf', 'mime_type' => 'application/pdf', 'size' => 1]);
    Invoice::create(['code' => "INV-{$name}", 'project_id' => $project->id, 'amount' => '500', 'currency' => 'EGP', 'issued_on' => '2026-12-01', 'published_at' => now()]);

    foreach (['draft', 'sent'] as $status) {
        Quotation::create(['code' => "QUO-{$name}-{$status}", 'client_id' => $client->id, 'title' => "Offer {$status}", 'currency' => 'EGP', 'status' => $status]);
        Contract::create(['code' => "CON-{$name}-{$status}", 'client_id' => $client->id, 'title' => "Deal {$status}", 'body' => '<p>Terms</p>', 'status' => $status]);
    }

    $path = UploadedFile::fake()->create('signed.pdf', 5, 'application/pdf')->store('attachments/contracts', 'local');
    Contract::where('code', "CON-{$name}-sent")->sole()->attachments()
        ->create(['path' => $path, 'original_name' => 'signed.pdf', 'mime_type' => 'application/pdf', 'size' => 5]);

    return $client;
}

test('a client sees their own work, and only what was sent to them', function () {
    $this->get(route('dashboard'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('portal/Home')
            ->has('projects', 1)->where('projects.0.name', 'Mine site')
            ->has('invoices', 1)->where('invoices.0.code', 'INV-Mine')
            ->has('quotations', 1)->where('quotations.0.code', 'QUO-Mine-sent')
            ->has('contracts', 1)->where('contracts.0.code', 'CON-Mine-sent')->has('contracts.0.files', 1))
        ->assertDontSee('Other')->assertDontSee('Secret');
});

test('a project page shows no costs, partner, internal notes or hidden items', function () {
    $project = Project::where('client_id', $this->mine->id)->sole();

    $this->get(route('portal.projects.show', $project))->assertOk()
        ->assertInertia(fn ($page) => $page->component('portal/Project')
            ->where('project.notes', 'Hello client')->has('milestones', 1)->has('updates', 0)->has('files', 0))
        ->assertDontSee('Secret')->assertDontSee('7.77');
    $this->get(route('portal.projects.files', [$project, $project->attachments()->sole()]))->assertNotFound();
});

test('a client opens and downloads their own papers', function () {
    $contract = Contract::where('code', 'CON-Mine-sent')->sole();

    // Papers are for reading: no printing or layout controls for a client.
    $this->get(route('portal.invoices.print', Invoice::where('code', 'INV-Mine')->sole()))->assertOk()
        ->assertInertia(fn ($page) => $page->where('readonly', true));
    $this->get(route('portal.quotations.print', Quotation::where('code', 'QUO-Mine-sent')->sole()))->assertOk();
    $this->get(route('portal.contracts.print', $contract))->assertOk();
    $this->get(route('portal.contracts.files', [$contract, $contract->attachments()->sole()]))->assertDownload('signed.pdf');
});

test('another client’s records and unsent drafts do not exist for a client', function () {
    $theirs = Contract::where('code', 'CON-Other-sent')->sole();
    $myContract = Contract::where('code', 'CON-Mine-sent')->sole();

    foreach ([
        route('portal.projects.show', Project::where('client_id', $this->other->id)->sole()),
        route('portal.invoices.print', Invoice::where('code', 'INV-Other')->sole()),
        route('portal.quotations.print', Quotation::where('code', 'QUO-Other-sent')->sole()),
        route('portal.quotations.print', Quotation::where('code', 'QUO-Mine-draft')->sole()),
        route('portal.contracts.print', $theirs),
        route('portal.contracts.print', Contract::where('code', 'CON-Mine-draft')->sole()),
        route('portal.contracts.files', [$theirs, $theirs->attachments()->sole()]),
        // Their file through my contract.
        route('portal.contracts.files', [$myContract, $theirs->attachments()->sole()]),
    ] as $url) {
        $this->get($url)->assertNotFound();
    }

    $this->get(route('admin.contracts.show', $myContract))->assertForbidden();
});

test('staff and accounts without a client record have no portal', function () {
    $invoice = Invoice::where('code', 'INV-Mine')->sole();
    $admin = User::factory()->create()->assignRole(RoleName::Admin->value);
    $orphan = User::factory()->create()->assignRole(RoleName::Client->value);

    $this->actingAs($admin)->get(route('portal.invoices.print', $invoice))->assertForbidden();
    $this->actingAs($orphan)->get(route('portal.invoices.print', $invoice))->assertForbidden();
    $this->get(route('dashboard'))->assertOk()->assertInertia(fn ($page) => $page->component('Dashboard'));
});

test('a client sees an invoice only while it is published', function () {
    $invoice = Invoice::where('code', 'INV-Mine')->sole();
    $accountant = User::factory()->create()->assignRole(RoleName::Accountant->value);

    $this->actingAs($accountant)->put(route('admin.invoices.publish', $invoice), ['publish' => false])->assertSessionHasNoErrors();
    $this->actingAs($this->mine->user)->get(route('portal.invoices.print', $invoice))->assertNotFound();
    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->has('invoices', 0));

    $this->actingAs($accountant)->put(route('admin.invoices.publish', $invoice), ['publish' => true])->assertSessionHasNoErrors();
    $this->actingAs($this->mine->user)->get(route('portal.invoices.print', $invoice))->assertOk();
    $this->put(route('admin.invoices.publish', $invoice), ['publish' => false])->assertForbidden();
});
