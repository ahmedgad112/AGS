<?php

namespace App\Http\Requests\Admin;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return ! $target instanceof User || Gate::allows('manage', $target);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower((string) $this->input('email'))]);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($this->route('user'))],
            'roles' => ['present', 'array'],
            'roles.*' => ['string', Rule::exists(Role::class, 'name')],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array{name: string, email: string, roles: array<int, string>, is_active: bool} */
    public function payload(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'email' => $this->string('email')->toString(),
            'roles' => $this->collect('roles')->map(fn (mixed $name): string => (string) $name)->values()->all(),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $roles = Role::with('permissions')->whereIn('name', $this->input('roles'))->get();

            $exceedsActor = $roles->contains(fn (Role $role): bool => $role->name === RoleName::SuperAdmin->value
                ? ! $this->user()->isSuperAdmin()
                : ! $this->user()->holdsAll($role->permissions->pluck('name')->all()));

            if ($exceedsActor) {
                $validator->errors()->add('roles', __('messages.roles.beyond_your_access'));
            }

            $target = $this->route('user');
            $keepsSuperAdmin = $this->boolean('is_active')
                && in_array(RoleName::SuperAdmin->value, $this->input('roles'), true);

            if ($target instanceof User && $target->isLastActiveSuperAdmin() && ! $keepsSuperAdmin) {
                $validator->errors()->add('roles', __('messages.users.last_super_admin'));
            }
        }];
    }
}
