<?php

namespace App\Http\Requests\Admin;

use App\Enums\EmploymentType;
use App\Enums\Permission;
use App\Http\Requests\Concerns\GuardsAccountAccess;
use App\Models\Client;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EmployeeRequest extends FormRequest
{
    use GuardsAccountAccess;

    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return ! $employee instanceof Employee || Gate::allows('manage', $employee->user);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower((string) $this->input('email'))]);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $employee = $this->route('employee');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', ...($employee instanceof Employee
                ? [Rule::unique(User::class)->ignore($employee->user_id)]
                : [])],
            'role' => ['nullable', 'string', Rule::exists(Role::class, 'name')],
            'is_active' => ['required', 'boolean'],
            'department_id' => ['nullable', Rule::exists(Department::class, 'id')],
            'phone' => ['nullable', 'string', 'max:40'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'specialization' => ['nullable', 'string', 'max:255'],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'joined_on' => ['nullable', 'date'],
            'salary' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999'],
            'avatar' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ];
    }

    /** The account this request is about, if one already exists. */
    public function account(): ?User
    {
        $employee = $this->route('employee');

        return $employee instanceof Employee ? $employee->user : User::where('email', $this->input('email'))->first();
    }

    /**
     * The roles the account ends up with. The form shows one role, so leaving it blank or
     * unchanged keeps everything the account already has.
     *
     * @return array<int, string>
     */
    public function roles(): array
    {
        $role = (string) $this->input('role');
        $current = $this->account()?->roles->pluck('name')->all() ?? [];

        if ($current !== [] && ($role === '' || $role === $current[0])) {
            return array_values($current);
        }

        return $role === '' ? [] : [$role];
    }

    /**
     * Employee columns, with salary only when the actor may set it.
     *
     * @return array<string, mixed>
     */
    public function profile(): array
    {
        $columns = ['department_id', 'phone', 'job_title', 'specialization', 'employment_type', 'joined_on'];

        if ($this->user()->can(Permission::EmployeesFinancials->value)) {
            $columns[] = 'salary';
        }

        return array_intersect_key($this->validated(), array_flip($columns));
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $account = $this->account();

            // Linking an existing account is limited to staff accounts the actor could already manage.
            if (! $this->route('employee') && $account && (! $this->user()->covers($account)
                || Employee::where('user_id', $account->id)->exists()
                || Client::withTrashed()->where('user_id', $account->id)->exists()
                || $account->hasRole('Client'))) {
                $validator->errors()->add('email', __('messages.employees.email_taken'));

                return;
            }

            $this->guardAccess($validator, 'role', $this->roles(), $this->boolean('is_active'), $account);
        }];
    }
}
