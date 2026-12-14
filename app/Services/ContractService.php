<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Models\Contract;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every change to a contract locks it first, so agreed terms cannot be edited underneath. */
class ContractService
{
    /**
     * Create a contract, or rewrite a draft.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(Contract $contract, array $data): Contract
    {
        return DB::transaction(function () use ($contract, $data): Contract {
            if ($contract->exists) {
                $contract = $this->lock($contract);
                $this->ensure($contract->status === ContractStatus::Draft);
                $contract->update($data);

                return $contract;
            }

            $contract->fill($data)->save();
            $contract->update(['code' => sprintf('CON-%05d', $contract->id)]);

            return $contract;
        });
    }

    public function send(Contract $contract): void
    {
        $this->move($contract, fn (Contract $current): bool => $current->status === ContractStatus::Draft,
            ['status' => ContractStatus::Sent]);
    }

    /** @param  array<string, mixed>  $acceptance  Who agreed, when, how, and who recorded it from where. */
    public function accept(Contract $contract, array $acceptance): void
    {
        $this->move($contract, fn (Contract $current): bool => $current->status === ContractStatus::Sent,
            ['status' => ContractStatus::Accepted, ...$acceptance]);
    }

    public function cancel(Contract $contract, string $reason): void
    {
        $this->move($contract,
            fn (Contract $current): bool => in_array($current->status, [ContractStatus::Draft, ContractStatus::Sent], true),
            ['status' => ContractStatus::Cancelled, 'cancel_reason' => $reason]);
    }

    /**
     * @param  Closure(Contract): bool  $allowed
     * @param  array<string, mixed>  $changes
     */
    private function move(Contract $contract, Closure $allowed, array $changes): void
    {
        DB::transaction(function () use ($contract, $allowed, $changes): void {
            $contract = $this->lock($contract);
            $this->ensure($allowed($contract));
            $contract->update($changes);
        });
    }

    private function lock(Contract $contract): Contract
    {
        return Contract::whereKey($contract->id)->lockForUpdate()->firstOrFail();
    }

    private function ensure(bool $allowed): void
    {
        if (! $allowed) {
            throw ValidationException::withMessages(['status' => __('messages.contracts.not_allowed')]);
        }
    }
}
