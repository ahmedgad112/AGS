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
        // No email is stored as null, so it never collides with another client's blank one.
        $this->merge(['email' => $this->filled('email') ? Str::lower((string) $this->input('email')) : null]);

        // The registration date is optional to type: it keeps the current one, or is today.
        if (! $this->filled('registered_on')) {
            $client = $this->route('client');
            $this->merge(['registered_on' => ($client instanceof Client ? $client->registered_on : now())->toDateString()]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $text = ['nullable', 'string', 'max:255'];
        $short = ['nullable', 'string', 'max:100'];
        $client = $this->route('client');
        // A portal account signs in with the email, so it cannot be cleared.
        $hasAccount = $client instanceof Client && $client->user_id !== null;

        return [
            'type' => ['required', Rule::enum(ClientType::class)],
            'name' => ['required', 'string', 'max:255'],
            'company' => $text,
            // Archived clients keep their email: restore the record instead of duplicating it.
            'email' => [$hasAccount ? 'required' : 'nullable', 'email', 'max:255', Rule::unique(Client::class)->ignore($this->route('client'))],
            'phone' => ['required', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'country' => $short,
            'city' => $short,
            'address' => $text,
            'tax_number' => $short,
            'commercial_number' => $short,
            'source' => ['required', Rule::enum(ClientSource::class)],
            'registered_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::enum(ClientStatus::class)],
            'avatar' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ];
    }
}
