<?php

namespace App\Services;

use App\Content\ContractBody;
use App\Content\InvoiceDesign;
use App\Enums\ContractParty;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Quotation;
use App\Models\QuotationItem;
use Carbon\CarbonInterface;

/** What every printed document says about the two sides. */
class PaperService
{
    public function __construct(private SettingsService $settings) {}

    /** @return array<string, mixed> */
    public function issuer(): array
    {
        $both = fn (string $key): array => ['ar' => $this->settings->get("{$key}_ar"), 'en' => $this->settings->get("{$key}_en")];

        return [
            'name' => $both('company_name'),
            'address' => $both('address'),
            'email' => $this->settings->get('email'),
            'phone' => $this->settings->get('phone'),
            'logo' => $this->settings->branding()['logo'],
        ];
    }

    /** @return array<string, mixed> */
    public function party(Contract $contract): array
    {
        if ($contract->party_type === ContractParty::Client) {
            return $this->client($contract->client);
        }

        $phone = $contract->party_type === ContractParty::Partner
            ? $contract->partner?->getAttribute('phone')
            : $contract->employee?->getAttribute('phone');

        return ['name' => $contract->partyName(), 'company' => null, 'phone' => $phone, 'email' => $contract->employee?->user->email, 'address' => null];
    }

    /** @return array<string, mixed> */
    public function client(?Client $client): array
    {
        return [
            'name' => $client?->name,
            'company' => $client?->company,
            'phone' => $client?->getAttribute('phone'),
            'email' => $client?->email,
            'address' => $client?->getAttribute('address'),
        ];
    }

    /** @return array<string, mixed> */
    public function invoiceRow(Invoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'code' => $invoice->code,
            'project' => $invoice->project?->getAttribute('name'),
            'client' => $invoice->project?->client?->getAttribute('name'),
            'amount' => $invoice->amount,
            'paid' => $invoice->paid_total,
            'remaining' => $invoice->remaining(),
            'currency' => $invoice->currency,
            'due_on' => $invoice->due_on?->toDateString(),
            'status' => $invoice->status(),
            'published' => $invoice->published_at !== null,
        ];
    }

    /**
     * The paper the client receives: nothing about referral companies or voided records.
     *
     * @return array<string, mixed>
     */
    public function invoice(Invoice $invoice): array
    {
        $invoice->load('project.client');

        return [
            'invoice' => [
                ...$this->invoiceRow($invoice),
                'issued_on' => $invoice->issued_on->toDateString(),
                'notes' => $invoice->notes,
            ],
            'client' => $this->client($invoice->project?->client),
            'payments' => $invoice->payments()->whereNull('voided_at')->orderBy('paid_on')->orderBy('id')->get()
                ->map(fn (InvoicePayment $payment): array => [
                    'id' => $payment->id,
                    'amount' => $payment->amount,
                    'paid_on' => $payment->paid_on->toDateString(),
                    'method' => $payment->method->value,
                ]),
            'issuer' => $this->issuer(),
            'design' => $this->design($invoice),
            'values' => $this->invoiceValues($invoice),
        ];
    }

    /**
     * The invoice's own layout, else the company's, else the built-in one.
     *
     * @return array{elements: list<array<string, mixed>>}
     */
    public function design(Invoice $invoice): array
    {
        return $invoice->design ?? $this->settings->get('invoice_design') ?? InvoiceDesign::default();
    }

    /**
     * What the brace names on the paper stand for.
     *
     * @return array<string, string>
     */
    public function invoiceValues(Invoice $invoice): array
    {
        $client = $invoice->project?->client;
        $issuer = $this->issuer();
        $money = fn (string $amount): string => number_format((float) $amount, 2).' '.$invoice->currency;
        $status = ['unpaid' => 'غير مدفوعة', 'partial' => 'مدفوعة جزئيًا', 'paid' => 'مدفوعة', 'overdue' => 'متأخرة', 'cancelled' => 'ملغاة'];

        return array_map(fn (mixed $value): string => (string) $value, [
            'code' => $invoice->code,
            'project' => $invoice->project?->getAttribute('name'),
            'client' => $client?->name,
            'client_company' => $client?->company,
            'client_phone' => $client?->getAttribute('phone'),
            'client_email' => $client?->email,
            'amount' => $money($invoice->amount),
            'paid' => $money($invoice->paid_total),
            'remaining' => $money($invoice->remaining()),
            'issued_on' => $invoice->issued_on->toDateString(),
            'due_on' => $invoice->due_on?->toDateString(),
            'notes' => $invoice->notes,
            'status' => $status[$invoice->status()] ?? '',
            'company' => $issuer['name']['ar'] ?? $issuer['name']['en'] ?? config('app.name'),
            'company_phone' => $issuer['phone'],
            'company_email' => $issuer['email'],
            'company_address' => $issuer['address']['ar'] ?? $issuer['address']['en'],
        ]);
    }

    /** @return array<string, mixed> */
    public function quotationRow(Quotation $quotation): array
    {
        return [
            'id' => $quotation->id,
            'code' => $quotation->code,
            'title' => $quotation->title,
            'client' => $quotation->client?->getAttribute('name'),
            'total' => $quotation->total,
            'currency' => $quotation->currency,
            'valid_until' => $quotation->valid_until?->toDateString(),
            'issued_on' => $this->day($quotation->created_at),
            'status' => $quotation->state(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function quotationItems(Quotation $quotation): array
    {
        return array_values($quotation->items()->get()->map(fn (QuotationItem $item): array => [
            'id' => $item->id,
            'description' => $item->description,
            'quantity' => $item->quantity,
            'unit_price' => $item->unit_price,
            'total' => $item->total,
        ])->all());
    }

    /** @return array<string, mixed> */
    public function quotation(Quotation $quotation): array
    {
        $quotation->load('client');

        return [
            'quotation' => [...$this->quotationRow($quotation), 'notes' => $quotation->notes],
            'items' => $this->quotationItems($quotation),
            'client' => $this->client($quotation->client),
            'issuer' => $this->issuer(),
        ];
    }

    /** @return array<string, mixed> */
    public function contractRow(Contract $contract): array
    {
        return [
            'id' => $contract->id,
            'code' => $contract->code,
            'title' => $contract->title,
            'client' => $contract->partyName(),
            'party_type' => $contract->party_type->value,
            'status' => $contract->status->value,
            'issued_on' => $this->day($contract->created_at),
        ];
    }

    /** @return array<string, mixed> */
    public function contract(Contract $contract): array
    {
        $contract->load(['client', 'employee.user', 'partner']);

        return [
            'contract' => [
                ...$this->contractRow($contract),
                'body' => ContractBody::html($contract->body),
                'accepted_name' => $contract->accepted_name,
                'accepted_on' => $contract->accepted_on?->toDateString(),
            ],
            'client' => $this->party($contract),
            'issuer' => $this->issuer(),
        ];
    }

    private function day(?CarbonInterface $moment): ?string
    {
        return $moment?->setTimezone((string) config('app.business_timezone'))->toDateString();
    }
}
