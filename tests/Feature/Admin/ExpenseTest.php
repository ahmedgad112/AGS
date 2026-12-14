<?php

use App\Enums\RoleName;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Partner;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo('2026-12-14 12:00:00');
    $this->accountant = User::factory()->create()->assignRole(RoleName::Accountant->value);
    $this->pm = User::factory()->create()->assignRole(RoleName::ProjectManager->value);
    $client = Client::create(['type' => 'individual', 'name' => 'C', 'registered_on' => '2026-01-01']);
    $this->project = Project::create([
        'name' => 'Clinic', 'client_id' => $client->id, 'status' => 'new', 'priority' => 'high',
        'contract_value' => '50000.00', 'currency' => 'USD',
    ]);
    $this->actingAs($this->accountant);
});

function spend(array $overrides = []): TestResponse
{
    return test()->post(route('admin.expenses.store'), [
        'amount' => '100.00', 'currency' => 'EGP', 'spent_on' => '2026-12-10', 'category' => 'hosting',
        'description' => 'Server', ...$overrides,
    ]);
}

test('an expense on a project takes the project currency and is listed per currency', function () {
    spend()->assertSessionHasNoErrors();
    spend(['project_id' => $this->project->id, 'currency' => 'EGP', 'amount' => '40'])->assertSessionHasNoErrors();

    expect(Expense::latest('id')->first())->currency->toBe('USD')->user_id->toBe($this->accountant->id);
    $this->get(route('admin.expenses.index'))->assertInertia(fn ($page) => $page
        ->component('admin/expenses/Index')
        ->where('totals', [['currency' => 'EGP', 'total' => '100.00'], ['currency' => 'USD', 'total' => '40.00']]));
});

test('a future date, a zero amount or an unknown category is refused', function () {
    spend(['spent_on' => '2026-12-15'])->assertSessionHasErrors('spent_on');
    spend(['amount' => '0'])->assertSessionHasErrors('amount');
    spend(['category' => 'bribes'])->assertSessionHasErrors('category');
});

test('an expense can be corrected or voided, and a void one leaves the totals', function () {
    spend();
    $expense = Expense::sole();
    $data = ['amount' => '150', 'currency' => 'EGP', 'spent_on' => '2026-12-11', 'category' => 'software', 'description' => 'Licence'];

    $this->post(route('admin.expenses.update', $expense), $data)->assertSessionHasNoErrors();
    expect($expense->fresh()->amount)->toBe('150.00');

    $this->put(route('admin.expenses.void', $expense), [])->assertSessionHasErrors('reason');
    $this->put(route('admin.expenses.void', $expense), ['reason' => 'Twice'])->assertSessionHasNoErrors();
    $this->post(route('admin.expenses.update', $expense), $data)->assertNotFound();
    $this->get(route('admin.expenses.index'))->assertInertia(fn ($page) => $page->where('totals', []));
});

test('a receipt is private and only streamed through its own expense', function () {
    spend(['receipt' => UploadedFile::fake()->create('bill.pdf', 20, 'application/pdf')])->assertSessionHasNoErrors();
    $expense = Expense::sole();
    spend();
    $receipt = $expense->attachments()->sole();

    $this->get(route('admin.expenses.receipt', [$expense, $receipt]))->assertDownload('bill.pdf');
    $this->get(route('admin.expenses.receipt', [Expense::latest('id')->first(), $receipt]))->assertNotFound();
    $this->actingAs($this->pm)->get(route('admin.expenses.receipt', [$expense, $receipt]))->assertForbidden();
});

test('the project page shows profit after the company share and live expenses', function () {
    $partner = Partner::create(['name' => 'Nour', 'default_commission_percent' => '20']);
    $this->project->update(['partner_id' => $partner->id, 'partner_commission_percent' => '20']);
    spend(['project_id' => $this->project->id, 'amount' => '45000']);

    $this->get(route('admin.projects.show', $this->project))->assertInertia(fn ($page) => $page
        ->where('profit', ['value' => '50000.00', 'share' => '10000.00', 'expenses' => '45000.00', 'profit' => '-5000.00']));
    $this->actingAs($this->pm)->get(route('admin.projects.show', $this->project))
        ->assertInertia(fn ($page) => $page->where('profit', null));
});

test('a project with expenses keeps its currency', function () {
    spend(['project_id' => $this->project->id]);
    $admin = User::factory()->create()->assignRole(RoleName::Admin->value);

    $this->actingAs($admin)->put(route('admin.projects.update', $this->project), [
        'name' => 'Clinic', 'client_id' => $this->project->client_id, 'status' => 'new', 'priority' => 'high', 'currency' => 'EGP',
    ])->assertSessionHasErrors('currency');
});

test('expenses need their own permission', function () {
    $this->actingAs($this->pm)->get(route('admin.expenses.index'))->assertForbidden();
    spend()->assertForbidden();

    $viewer = User::factory()->create()->givePermissionTo('admin.access', 'expenses.view');
    $this->actingAs($viewer)->get(route('admin.expenses.index'))->assertOk();
    spend()->assertForbidden();
});
