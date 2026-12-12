<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public const array TEXT_KEYS = [
        'company_name_en', 'company_name_ar', 'email', 'phone', 'whatsapp', 'address_en', 'address_ar',
        'business_hours_en', 'business_hours_ar', 'facebook', 'linkedin', 'instagram', 'x', 'github', 'default_currency',
    ];

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $text = ['nullable', 'string', 'max:255'];
        $link = ['nullable', 'url:http,https', 'max:255'];

        return [
            'company_name_en' => ['required', 'string', 'max:255'],
            'company_name_ar' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => $text,
            'whatsapp' => $text,
            'address_en' => $text,
            'address_ar' => $text,
            'business_hours_en' => $text,
            'business_hours_ar' => $text,
            'facebook' => $link,
            'linkedin' => $link,
            'instagram' => $link,
            'x' => $link,
            'github' => $link,
            'default_currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ];
    }
}
