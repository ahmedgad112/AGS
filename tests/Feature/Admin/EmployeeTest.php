<?php

use App\Enums\Permission;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Notification::fake();
    $this->super = User::factory()->create()->assignRole(RoleName::SuperAdmin->value);
    $this->admin = User::factory()->create()->assignRole(RoleName::Admin->value);
});

function employeePayload(array $overrides = []): array
{
    return [
        'name' => 'Sara', 'email' => 'sara@example.com', 'role' => RoleName::Developer->value, 'is_active' => true,
        'employment_type' => 'full_time', 'job_title' => 'Developer', 'salary' => '15000.50',
        ...$overrides,
    ];
}

/** Manages employees but holds nothing else, and cannot see money. */
function hrOfficer(): User
{
    $role = Role::create(['name' => 'HR']);
    $role->givePermissionTo([
        Permission::AdminAccess->value, Permission::EmployeesView->value,
        Permission::EmployeesCreate->value, Permission::EmployeesUpdate->value,
    ]);

    return User::factory()->create()->assignRole($role);
}

test('creating an employee creates the account and a code', function () {
    $department = Department::create(['name_en' => 'Engineering', 'name_ar' => 'الهندسة']);

    $this->actingAs($this->admin)
        ->post(route('admin.employees.store'), employeePayload(['department_id' => $department->id]))
        ->assertSessionHasNoErrors();

    $employee = Employee::sole();
    expect($employee->code)->toBe(sprintf('EMP-%05d', $employee->id))
        ->and($employee->salary)->toBe('15000.50')
        ->and($employee->user->hasRole(RoleName::Developer->value))->toBeTrue();
});

test('salary is hidden without the financial permission and never audited', function () {
    $this->actingAs($this->admin)->post(route('admin.employees.store'), employeePayload());
    $employee = Employee::sole();
    $officer = hrOfficer();

    $this->actingAs($officer)->get(route('admin.employees.show', $employee))
        ->assertInertia(fn ($page) => $page->missing('employee.salary'));
    $this->actingAs($this->admin)->get(route('admin.employees.show', $employee))
        ->assertInertia(fn ($page) => $page->where('employee.salary', '15000.50'));

    // Someone without the permission can neither set nor clear it.
    $employee->user->syncRoles([]);
    $this->actingAs($officer)->put(route('admin.employees.update', $employee), employeePayload(['role' => null, 'salary' => '1']))
        ->assertSessionHasNoErrors();
    expect($employee->fresh()->salary)->toBe('15000.50')
        ->and(AuditLog::all()->toJson())->not->toContain('15000');
});

test('an officer cannot hand out more access than they hold or edit a stronger account', function () {
    $officer = hrOfficer();

    $this->actingAs($officer)->post(route('admin.employees.store'), employeePayload(['role' => RoleName::Admin->value]))
        ->assertSessionHasErrors('role');
    $this->post(route('admin.employees.store'), employeePayload(['email' => $this->super->email, 'role' => null]))
        ->assertSessionHasErrors('email');

    expect(Employee::count())->toBe(0);
});

test('an existing staff account can become an employee, a client account cannot', function () {
    $this->actingAs($this->super)->post(route('admin.employees.store'), employeePayload([
        'name' => $this->admin->name, 'email' => $this->admin->email, 'role' => RoleName::Admin->value,
    ]))->assertSessionHasNoErrors();
    expect(Employee::sole()->user_id)->toBe($this->admin->id);

    $client = User::factory()->create()->assignRole(RoleName::Client->value);
    $this->post(route('admin.employees.store'), employeePayload(['email' => $client->email]))
        ->assertSessionHasErrors('email');
});

test('departments can be managed by those who update employees', function () {
    $this->actingAs($this->admin)->post(route('admin.departments.store'), ['name_en' => 'Design', 'name_ar' => 'التصميم'])
        ->assertSessionHasNoErrors();
    $this->delete(route('admin.departments.destroy', Department::sole()))->assertSessionHasNoErrors();

    expect(Department::count())->toBe(0);

    $developer = User::factory()->create()->assignRole(RoleName::Developer->value);
    $this->actingAs($developer)->post(route('admin.departments.store'), ['name_en' => 'X', 'name_ar' => 'س'])->assertForbidden();
    $this->get(route('admin.employees.index'))->assertForbidden();
});

test('linking an account without choosing a role keeps its access', function () {
    $developer = User::factory()->create()->assignRole(RoleName::Developer->value);

    $this->actingAs($this->admin)
        ->post(route('admin.employees.store'), employeePayload(['email' => $developer->email, 'role' => null]))
        ->assertSessionHasNoErrors();

    expect($developer->fresh()->hasRole(RoleName::Developer->value))->toBeTrue();
    $this->actingAs($developer->fresh())->get(route('admin.dashboard'))->assertOk();
});

test('editing an employee keeps roles the form does not show', function () {
    $this->actingAs($this->admin)->post(route('admin.employees.store'), employeePayload());
    $employee = Employee::sole();
    $employee->user->assignRole(RoleName::Designer->value);
    $shown = $employee->user->fresh()->roles->first()->name;

    $this->put(route('admin.employees.update', $employee), employeePayload(['role' => $shown]))
        ->assertSessionHasNoErrors();

    expect($employee->user->fresh()->roles->pluck('name')->all())
        ->toEqualCanonicalizing([RoleName::Developer->value, RoleName::Designer->value]);
});
