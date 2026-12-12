<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Enums\RoleName;
use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->route('role');

        return ! $role instanceof Role || ($role->name !== RoleName::SuperAdmin->value
            && $this->user()->holdsAll($role->permissions->pluck('name')->all()));
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique(Role::class)->ignore($this->route('role'))],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::in(Permission::values())],
        ];
    }

    /** @return array{name: string, permissions: array<int, string>} */
    public function payload(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'permissions' => $this->collect('permissions')->map(fn (mixed $name): string => (string) $name)->values()->all(),
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $role = $this->route('role');

            if ($role instanceof Role && $role->isDefault() && $this->input('name') !== $role->name) {
                $validator->errors()->add('name', __('messages.roles.default_name'));
            }

            if (! $this->user()->holdsAll($this->input('permissions'))) {
                $validator->errors()->add('permissions', __('messages.roles.beyond_your_access'));
            }
        }];
    }
}
