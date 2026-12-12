<?php

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->accountant = User::factory()->create()->assignRole(RoleName::Accountant->value);
    $this->pm = User::factory()->create()->assignRole(RoleName::ProjectManager->value);
    $this->client = Client::create(['type' => 'individual', 'name' => 'C', 'email' => 'c@example.com', 'registered_on' => '2026-01-01']);
    $this->project = billedProject();
    $this->actingAs($this->accountant);
});

function billedProject(array $overrides = []): Project
{
    return Project::create([
        'name' => 'Clinic', 'client_id' => test()->client->id, 'status' => 'new', 'priority' => 'high',
        'contract_value' => '50000.00', 'currency' => 'EGP', ...$overrides,
    ]);
}

function makeInvoice(string $amount = '30000.00', array $overrides = [], ?Project $project = null): Invoice
{
    test()->post(route('admin.invoices.store'), [
        'project_id' => ($project ?? test()->project)->id, 'amount' => $amount, 'issued_on' => '2026-12-01', ...$overrides,
    ])->assertSessionHasNoErrors();

    return Invoice::latest('id')->first();
}

function pay(Invoice $invoice, string $amount, array $overrides = []): TestResponse
{
    return test()->post(route('admin.invoices.payments.store', $invoice), [
        'amount' => $amount, 'paid_on' => '2026-12-02', 'method' => 'instapay', ...$overrides,
    ]);
}

test('an invoice gets a code and the project currency, and suggests what is left to bill', function () {
    $invoice = makeInvoice();

    expect($invoice->code)->toBe(sprintf('INV-%05d', $invoice->id))->and($invoice->currency)->toBe('EGP')
        ->and($invoice->status())->toBe('unpaid');
    $this->get(route('admin.invoices.create', ['project' => $this->project->id]))
        ->assertInertia(fn ($page) => $page->where('projects.0.remaining', '20000.00'));
});

test('the project page offers what is left to bill today', function () {
    makeInvoice();

    $this->get(route('admin.projects.show', $this->project))->assertInertia(fn ($page) => $page
        ->where('money.unbilled', '20000.00')->where('money.today', Invoice::today()));
});

test('payments move the invoice to paid and never exceed what remains', function () {
    $invoice = makeInvoice();

    pay($invoice, '10000.10')->assertSessionHasNoErrors();
    expect($invoice->fresh())->paid_total->toBe('10000.10')->and($invoice->fresh()->status())->toBe('partial');

    pay($invoice, '20000.00')->assertSessionHasErrors('amount');
    pay($invoice, '0')->assertSessionHasErrors('amount');
    pay($invoice, '5', ['paid_on' => now()->addDays(3)->toDateString()])->assertSessionHasErrors('paid_on');
    pay($invoice, '19999.90')->assertSessionHasNoErrors();
    expect($invoice->fresh()->status())->toBe('paid');
});

test('a voided payment restores the balance, and only then can the invoice be cancelled', function () {
    $invoice = makeInvoice();
    pay($invoice, '30000')->assertSessionHasNoErrors();
    $payment = $invoice->payments()->sole();

    $this->put(route('admin.invoices.cancel', $invoice), ['reason' => 'Wrong'])->assertSessionHasErrors('reason');
    $this->put(route('admin.invoices.payments.void', [$invoice, $payment]), ['reason' => 'Typo'])->assertSessionHasNoErrors();
    expect($invoice->fresh())->paid_total->toBe('0.00');

    $this->put(route('admin.invoices.cancel', $invoice), ['reason' => 'Wrong'])->assertSessionHasNoErrors();
    expect($invoice->fresh()->status())->toBe('cancelled');
    pay($invoice, '1')->assertSessionHasErrors('amount');
});

test('the list filters by state and totals each currency apart', function () {
    $this->travelTo('2026-12-13 12:00:00');
    $late = makeInvoice('100', ['due_on' => '2026-12-12']);
    $paid = makeInvoice('200');
    pay($paid, '200')->assertSessionHasNoErrors();
    makeInvoice('40', project: billedProject(['currency' => 'USD']));
    $cancelled = makeInvoice('999');
    $this->put(route('admin.invoices.cancel', $cancelled), ['reason' => 'x'])->assertSessionHasNoErrors();

    foreach (['overdue' => [$late->id], 'paid' => [$paid->id], 'cancelled' => [$cancelled->id]] as $status => $ids) {
        $this->get(route('admin.invoices.index', ['status' => $status]))->assertInertia(fn ($page) => $page
            ->where('invoices.data', fn ($rows) => collect($rows)->pluck('id')->all() === $ids));
    }

    $this->get(route('admin.invoices.index'))->assertInertia(fn ($page) => $page->where('totals', [
        ['currency' => 'EGP', 'total' => '300.00', 'paid' => '200.00', 'remaining' => '100.00'],
        ['currency' => 'USD', 'total' => '40.00', 'paid' => '0.00', 'remaining' => '40.00'],
    ]));
});

test('the company share is paid out in parts and never beyond it', function () {
    $partner = Partner::create(['name' => 'Nour', 'default_commission_percent' => '20']);
    $this->project->update(['partner_id' => $partner->id, 'partner_commission_percent' => '20']);
    $url = route('admin.projects.payouts.store', $this->project);
    $data = ['amount' => '4000', 'paid_on' => '2026-12-02', 'method' => 'cash'];

    $this->post($url, $data)->assertSessionHasNoErrors();
    $this->post($url, [...$data, 'amount' => '6000.01'])->assertSessionHasErrors('amount');
    $this->get(route('admin.invoices.index'))->assertInertia(fn ($page) => $page
        ->where('shares.0.remaining', '6000.00')->where('shares.0.partner', 'Nour'));
    $this->get(route('admin.projects.show', $this->project))->assertInertia(fn ($page) => $page
        ->where('money.share.total', '10000.00')->where('money.share.paid', '4000.00'));

    $this->put(route('admin.projects.payouts.void', [$this->project, $this->project->payouts()->sole()]), ['reason' => 'Typo'])
        ->assertSessionHasNoErrors();
    $this->get(route('admin.projects.show', $this->project))->assertInertia(fn ($page) => $page->where('money.share.paid', '0.00'));
});

test('money screens need the invoice permission', function () {
    $invoice = makeInvoice();
    expect($this->accountant->can('invoices.manage'))->toBeTrue();

    $this->actingAs($this->pm)->get(route('admin.invoices.index'))->assertForbidden();
    $this->get(route('admin.invoices.show', $invoice))->assertForbidden();
    pay($invoice, '1')->assertForbidden();
    $this->get(route('admin.projects.show', $this->project))->assertInertia(fn ($page) => $page->where('money', null));

    $viewer = User::factory()->create()->givePermissionTo('admin.access', 'projects.view', 'invoices.view');
    $this->actingAs($viewer)->get(route('admin.invoices.index'))->assertInertia(fn ($page) => $page->where('shares', []));
    pay($invoice, '1')->assertForbidden();
});

test('a project with invoices keeps its currency', function () {
    makeInvoice();
    $admin = User::factory()->create()->assignRole(RoleName::Admin->value);

    $this->actingAs($admin)->put(route('admin.projects.update', $this->project), [
        'name' => 'Clinic', 'client_id' => $this->client->id, 'status' => 'new', 'priority' => 'high', 'currency' => 'USD',
    ])->assertSessionHasErrors('currency');
});

test('the printed invoice lists live payments and says nothing about the referral company', function () {
    $partner = Partner::create(['name' => 'Nour', 'default_commission_percent' => '20']);
    $this->project->update(['partner_id' => $partner->id, 'partner_commission_percent' => '20']);
    $invoice = makeInvoice();
    pay($invoice, '100')->assertSessionHasNoErrors();
    pay($invoice, '50')->assertSessionHasNoErrors();
    $this->put(route('admin.invoices.payments.void', [$invoice, $invoice->payments()->latest('id')->first()]), ['reason' => 'x']);

    $this->get(route('admin.invoices.print', $invoice))->assertOk()->assertDontSee('Nour')
        ->assertInertia(fn ($page) => $page->component('admin/invoices/Print')
            ->has('payments', 1)->where('payments.0.amount', '100.00')->where('client.name', 'C'));

    $this->actingAs($this->pm)->get(route('admin.invoices.print', $invoice))->assertForbidden();
});

test('a payment can be corrected within what the invoice allows, and the change is logged', function () {
    $invoice = makeInvoice();
    pay($invoice, '1000')->assertSessionHasNoErrors();
    $payment = $invoice->payments()->sole();
    $url = route('admin.invoices.payments.update', [$invoice, $payment]);
    $data = ['amount' => '30000', 'paid_on' => '2026-12-03', 'method' => 'cash', 'note' => 'Corrected'];

    $this->put($url, [...$data, 'amount' => '30000.01'])->assertSessionHasErrors('amount');
    $this->put($url, $data)->assertSessionHasNoErrors();

    expect($invoice->fresh())->paid_total->toBe('30000.00')
        ->and($payment->fresh())->note->toBe('Corrected')->user_id->toBe($this->accountant->id)
        ->and(AuditLog::where('auditable_type', $payment->getMorphClass())->where('event', 'updated')->exists())->toBeTrue();
    $this->actingAs($this->pm)->put($url, $data)->assertForbidden();
});

test('a payout to the company can be corrected up to its share', function () {
    $partner = Partner::create(['name' => 'Nour', 'default_commission_percent' => '20']);
    $this->project->update(['partner_id' => $partner->id, 'partner_commission_percent' => '20']);
    $data = ['amount' => '4000', 'paid_on' => '2026-12-02', 'method' => 'cash'];
    $this->post(route('admin.projects.payouts.store', $this->project), $data)->assertSessionHasNoErrors();
    $url = route('admin.projects.payouts.update', [$this->project, $this->project->payouts()->sole()]);

    $this->put($url, [...$data, 'amount' => '10000.01'])->assertSessionHasErrors('amount');
    $this->put($url, [...$data, 'amount' => '10000', 'note' => 'All of it'])->assertSessionHasNoErrors();
    expect($this->project->payouts()->sole())->amount->toBe('10000.00')->note->toBe('All of it');
});
