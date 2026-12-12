<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Models\Client;
use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->user()->isLastActiveSuperAdmin()) {
                $validator->errors()->add('password', __('messages.users.last_super_admin'));
            }

            // Company records hang off these accounts.
            if (Client::withTrashed()->where('user_id', $this->user()->id)->exists()
                || Employee::where('user_id', $this->user()->id)->exists()) {
                $validator->errors()->add('password', __('messages.users.has_records'));
            }
        }];
    }
}
