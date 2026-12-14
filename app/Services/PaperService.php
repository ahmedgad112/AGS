<?php

namespace App\Services;

use App\Enums\ContractParty;
use App\Models\Client;
use App\Models\Contract;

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
}
