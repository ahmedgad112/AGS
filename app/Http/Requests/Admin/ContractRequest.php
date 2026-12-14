<?php

namespace App\Http\Requests\Admin;

use App\Content\ContractBody;
use App\Enums\ContractParty;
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

    public function authorize(): bool
    {
        $party = ContractParty::tryFrom((string) $this->input('party_type', 'client'));
        $contract = $this->route('contract');

        // Both the kind being saved and the kind being edited must be open to this person.
        return ($party === null || Contract::allows($this->user(), $party))
            && (! $contract instanceof Contract || Contract::allows($this->user(), $contract->party_type));
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $contract = $this->route('contract');
        $current = $contract instanceof Contract ? $contract->client_id : null;
        $client = $this->integer('client_id');
        $party = (string) $this->input('party_type');

        return [
            'party_type' => ['required', Rule::enum(ContractParty::class)],
            'client_id' => $party === 'client' ? ['required', Rule::exists('clients', 'id')->where(fn ($query) => $query
                ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $current)))] : ['exclude'],
            'employee_id' => $party === 'employee' ? ['nullable', Rule::exists('employees', 'id')] : ['exclude'],
            'partner_id' => $party === 'partner' ? ['nullable', Rule::exists('partners', 'id')] : ['exclude'],
            // Needed when the other side is not picked from a record.
            'party_name' => $party === 'client' ? ['exclude'] : ['nullable', 'string', 'max:255',
                Rule::requiredIf(fn (): bool => ! $this->filled($party === 'employee' ? 'employee_id' : 'partner_id'))],
            // A linked quotation or project must be this client's.
            'quotation_id' => $party === 'client' ? ['nullable', Rule::exists('quotations', 'id')->where('client_id', $client)] : ['exclude'],
            'project_id' => $party === 'client' ? ['nullable', Rule::exists('projects', 'id')->where('client_id', $client)] : ['exclude'],
            'title' => ['required', 'string', 'max:255'],
            // The terms may be left out when the contract itself is uploaded as a file.
            'body' => [Rule::requiredIf(fn (): bool => ! $this->hasFile('file')
                && ! ($contract instanceof Contract && $contract->attachments()->exists())), 'nullable', 'string', 'max:300000'],
            'file' => $contract instanceof Contract ? ['prohibited'] : ['nullable', self::fileRule()],
            // Only an uploaded contract can be recorded as signed from the start.
            'signed_on' => $contract instanceof Contract ? ['prohibited']
                : ['nullable', 'date', 'before_or_equal:'.Invoice::today(), Rule::prohibitedIf(! $this->hasFile('file'))],
        ];
    }

    /** @return array<string, mixed> */
    public function record(): array
    {
        $data = [
            'client_id' => null, 'employee_id' => null, 'partner_id' => null, 'party_name' => null,
            'quotation_id' => null, 'project_id' => null,
            ...$this->safe()->except(['file', 'signed_on']),
        ];
        $data['body'] ??= '';

        return $data;
    }

    protected function prepareForValidation(): void
    {
        $body = $this->input('body');

        $this->merge([
            'party_type' => $this->input('party_type') ?: 'client',
            'body' => is_string($body) ? ContractBody::clean($body) : $body,
        ]);
    }
}
