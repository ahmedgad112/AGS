<?php

namespace App\Http\Requests\Admin;

use App\Enums\ClientSource;
use App\Enums\ClientStatus;
use App\Enums\ClientType;
use App\Models\Client;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower((string) $this->input('email'))]);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $text = ['nullable', 'string', 'max:255'];
        $short = ['nullable', 'string', 'max:100'];

        return [
            'type' => ['required', Rule::enum(ClientType::class)],
            'name' => ['required', 'string', 'max:255'],
            'company' => [...$text, 'required_if:type,company'],
            // Archived clients keep their email: restore the record instead of duplicating it.
            'email' => ['required', 'email', 'max:255', Rule::unique(Client::class)->ignore($this->route('client'))],
            'phone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'country' => $short,
            'city' => $short,
            'address' => $text,
            'tax_number' => $short,
            'commercial_number' => $short,
            'source' => ['nullable', Rule::enum(ClientSource::class)],
            'registered_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::enum(ClientStatus::class)],
            'avatar' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ];
    }
}
