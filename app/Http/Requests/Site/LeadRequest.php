<?php

namespace App\Http\Requests\Site;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class LeadRequest extends PublicFormRequest
{
    public const array ATTACHMENT_TYPES = ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'zip'];

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+()\-\s]{6,}$/'],
            'whatsapp' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-\s]{6,}$/'],
            'service_id' => ['nullable', Rule::exists('services', 'id')->where('is_published', true)->whereNull('deleted_at')],
            'project_type' => ['nullable', 'string', 'max:255'],
            'budget' => ['nullable', 'string', 'max:100'],
            'expected_delivery' => ['nullable', 'date', 'after_or_equal:today'],
            'description' => ['required', 'string', 'max:5000'],
            'preferred_contact' => ['required', Rule::in(['email', 'phone', 'whatsapp'])],
            'attachments' => ['nullable', 'array', 'max:5'],
            // Both checks matter: the extension, and what the content really is.
            'attachments.*' => [File::types(self::ATTACHMENT_TYPES)->max('10mb'), 'extensions:'.implode(',', self::ATTACHMENT_TYPES)],
        ];
    }
}
