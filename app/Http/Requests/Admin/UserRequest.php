<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\GuardsAccountAccess;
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
    use GuardsAccountAccess;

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

            $target = $this->route('user');
            $this->guardAccess($validator, 'roles', $this->input('roles'), $this->boolean('is_active'), $target instanceof User ? $target : null);
        }];
    }
}
