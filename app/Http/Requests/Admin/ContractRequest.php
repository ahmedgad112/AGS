<?php

namespace App\Http\Requests\Admin;

use App\Models\Contract;
use App\Models\Invoice;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ContractRequest extends FormRequest
{
    public const array FILE_TYPES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg', 'webp', 'zip'];

    public static function fileRule(): File
    {
        return File::types(self::FILE_TYPES)->max(10 * 1024);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $contract = $this->route('contract');
        $current = $contract instanceof Contract ? $contract->client_id : null;
        $client = $this->integer('client_id');

        return [
            'client_id' => ['required', Rule::exists('clients', 'id')->where(fn ($query) => $query
                ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $current)))],
            // A linked quotation or project must be this client's.
            'quotation_id' => ['nullable', Rule::exists('quotations', 'id')->where('client_id', $client)],
            'project_id' => ['nullable', Rule::exists('projects', 'id')->where('client_id', $client)],
            'title' => ['required', 'string', 'max:255'],
            // The terms may be left out when the contract itself is uploaded as a file.
            'body' => [Rule::requiredIf(fn (): bool => ! $this->hasFile('file')
                && ! ($contract instanceof Contract && $contract->attachments()->exists())), 'nullable', 'string', 'max:50000'],
            'file' => $contract instanceof Contract ? ['prohibited'] : ['nullable', self::fileRule()],
            // Only an uploaded contract can be recorded as signed from the start.
            'signed_on' => $contract instanceof Contract ? ['prohibited']
                : ['nullable', 'date', 'before_or_equal:'.Invoice::today(), Rule::prohibitedIf(! $this->hasFile('file'))],
        ];
    }

    /** @return array<string, mixed> */
    public function record(): array
    {
        $data = ['quotation_id' => null, 'project_id' => null, ...$this->safe()->except(['file', 'signed_on'])];
        $data['body'] ??= '';

        return $data;
    }
}
