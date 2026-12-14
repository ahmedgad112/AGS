<?php

namespace App\Http\Requests\Admin;

use App\Models\Quotation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuotationRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $quotation = $this->route('quotation');
        $current = $quotation instanceof Quotation ? $quotation->client_id : null;

        return [
            'client_id' => ['required', Rule::exists('clients', 'id')->where(fn ($query) => $query
                ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $current)))],
            'title' => ['required', 'string', 'max:255'],
            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'valid_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['required', 'decimal:0,2', 'gt:0', 'max:999999'],
            'items.*.unit_price' => ['required', 'decimal:0,2', 'min:0', 'max:999999999999'],
        ];
    }
}
