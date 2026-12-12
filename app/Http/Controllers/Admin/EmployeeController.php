<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmploymentType;
use App\Enums\Permission;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmployeeRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Services\AvatarService;
use App\Services\EmployeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    public function __construct(private EmployeeService $employees) {}

    public function index(Request $request): Response
    {
        $search = (string) $request->string('search');
        $department = $request->integer('department');

        return Inertia::render('admin/employees/Index', [
            'filters' => ['search' => $search, 'department' => $department ?: ''],
            'departments' => $this->departments(),
            'employees' => Employee::with(['user.roles', 'department'])
                ->when($department, fn ($query) => $query->where('department_id', $department))
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('job_title', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($query) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"))))
                ->latest('id')->paginate(20)->withQueryString()
                ->through(fn (Employee $employee): array => $this->details($employee)),
        ]);
    }

    public function create(): Response
    {
        return $this->form();
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        return $this->save($request, new Employee);
    }

    public function show(Request $request, Employee $employee): Response
    {
        return Inertia::render('admin/employees/Show', [
            'impersonate' => request()->user()->canImpersonate($employee->user) ? $employee->user->id : null,
            'employee' => $this->details($employee, $request),
            'canManage' => $request->user()->covers($employee->user),
            'workload' => $this->workload($employee->user_id),
        ]);
    }

    /** @return array<string, int|string> */
    private function workload(int $userId): array
    {
        $assigned = fn () => Task::whereHas('assignees', fn ($query) => $query->whereKey($userId))->whereHas('project');

        return [
            'projects' => Project::where(fn ($query) => $query
                ->where('manager_id', $userId)
                ->orWhereHas('members', fn ($query) => $query->whereKey($userId)))->count(),
            'tasks' => $assigned()->count(),
            'completed' => $assigned()->where('status', TaskStatus::Completed)->count(),
            'pending' => $assigned()->where('status', '!=', TaskStatus::Completed)->count(),
            'overdue' => $assigned()->overdue()->count(),
            'hours' => number_format((float) TimeEntry::where('user_id', $userId)->sum('hours'), 2, '.', ''),
        ];
    }

    public function edit(Request $request, Employee $employee): Response
    {
        Gate::authorize('manage', $employee->user);

        return $this->form($this->details($employee, $request));
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        return $this->save($request, $employee);
    }

    public function avatar(Employee $employee, AvatarService $avatars): StreamedResponse
    {
        return $avatars->response($employee->avatar_path);
    }

    private function save(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $employee = $this->employees->save($employee, $request->account(), [
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'roles' => $request->roles(),
            'is_active' => $request->boolean('is_active'),
        ], $request->profile(), $request->file('avatar'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.employees.saved')]);

        return to_route('admin.employees.show', $employee);
    }

    /** @param  array<string, mixed>|null  $employee */
    private function form(?array $employee = null): Response
    {
        return Inertia::render('admin/employees/Form', [
            'employee' => $employee,
            'departments' => $this->departments(),
            'roles' => Role::where('name', '!=', 'Client')->orderBy('id')->pluck('name'),
            'employmentTypes' => array_column(EmploymentType::cases(), 'value'),
        ]);
    }

    /** @return list<array{id: int, name: string, name_en: string, name_ar: string}> */
    private function departments(): array
    {
        return array_values(Department::orderBy('name_en')->get()
            ->map(fn (Department $department): array => [
                'id' => (int) $department->getKey(), 'name' => (string) $department->translated('name'),
                'name_en' => (string) $department->getAttribute('name_en'), 'name_ar' => (string) $department->getAttribute('name_ar'),
            ])
            ->all());
    }

    /**
     * Salary is included only for a request made by someone allowed to see it.
     *
     * @return array<string, mixed>
     */
    private function details(Employee $employee, ?Request $request = null): array
    {
        $details = [
            'id' => $employee->id,
            'code' => $employee->code,
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'is_active' => $employee->user->is_active,
            'role' => $employee->user->roles->first()?->getAttribute('name'),
            'department_id' => $employee->getAttribute('department_id'),
            'department' => $employee->department?->translated('name'),
            'phone' => $employee->getAttribute('phone'),
            'job_title' => $employee->getAttribute('job_title'),
            'specialization' => $employee->getAttribute('specialization'),
            'employment_type' => $employee->employment_type->value,
            'joined_on' => $employee->joined_on?->format('Y-m-d'),
            'has_avatar' => $employee->avatar_path !== null,
        ];

        if ($request?->user()?->can(Permission::EmployeesFinancials->value)) {
            $details['salary'] = $employee->salary;
        }

        return $details;
    }
}
