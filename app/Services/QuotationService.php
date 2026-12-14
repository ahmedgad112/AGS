<?php

namespace App\Services;

use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Enums\QuotationStatus;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every change to a quotation locks it first, so a sent price cannot be edited underneath. */
class QuotationService
{
    public function __construct(private FinanceService $finance, private ProjectService $projects) {}

    /**
     * Create a quotation, or rewrite a draft with its lines.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array{description: string, quantity: numeric-string, unit_price: numeric-string}>  $items
     */
    public function save(Quotation $quotation, array $data, array $items): Quotation
    {
        return DB::transaction(function () use ($quotation, $data, $items): Quotation {
            if ($quotation->exists) {
                $quotation = $this->lock($quotation);
                $this->ensure($quotation->status === QuotationStatus::Draft);
            }

            $lines = array_map(fn (array $item): array => [
                ...$item,
                // Half a cent rounds up.
                'total' => bcadd(bcmul((string) $item['quantity'], (string) $item['unit_price'], 4), '0.005', 2),
            ], array_values($items));
            $total = $this->finance->sum(array_column($lines, 'total'));

            if (bccomp($total, '999999999999', 2) > 0) {
                throw ValidationException::withMessages(['items' => __('messages.quotations.too_large')]);
            }

            $isNew = ! $quotation->exists;
            $quotation->fill([...$data, 'total' => $total])->save();

            if ($isNew) {
                $quotation->update(['code' => sprintf('QUO-%05d', $quotation->id)]);
            }

            $quotation->items()->delete();
            $quotation->items()->createMany($lines);

            return $quotation;
        });
    }

    public function send(Quotation $quotation): void
    {
        $this->move($quotation, QuotationStatus::Sent, fn (Quotation $current): bool => $current->status === QuotationStatus::Draft);
    }

    public function accept(Quotation $quotation): void
    {
        $this->move($quotation, QuotationStatus::Accepted,
            fn (Quotation $current): bool => $current->status === QuotationStatus::Sent && ! $current->isExpired());
    }

    public function reject(Quotation $quotation): void
    {
        $this->move($quotation, QuotationStatus::Rejected, fn (Quotation $current): bool => $current->status === QuotationStatus::Sent);
    }

    public function cancel(Quotation $quotation, string $reason): void
    {
        $this->move($quotation, QuotationStatus::Cancelled,
            fn (Quotation $current): bool => in_array($current->status, [QuotationStatus::Draft, QuotationStatus::Sent], true),
            ['cancel_reason' => $reason]);
    }

    /** Start the project the client agreed to. It happens once. */
    public function convert(Quotation $quotation, User $actor): Project
    {
        return DB::transaction(function () use ($quotation, $actor): Project {
            $quotation = $this->lock($quotation);
            $this->ensure($quotation->status === QuotationStatus::Accepted && $quotation->project_id === null
                && $quotation->client !== null && ! $quotation->client->trashed());

            $project = $this->projects->save(new Project, [
                'name' => $quotation->title,
                'client_id' => $quotation->client_id,
                'contract_value' => $quotation->total,
                'currency' => $quotation->currency,
                'priority' => Priority::Medium,
            ], ProjectStatus::New, null, [], [], $actor);
            $quotation->update(['project_id' => $project->id]);

            return $project;
        });
    }

    /**
     * @param  Closure(Quotation): bool  $allowed
     * @param  array<string, mixed>  $extra
     */
    private function move(Quotation $quotation, QuotationStatus $to, Closure $allowed, array $extra = []): void
    {
        DB::transaction(function () use ($quotation, $to, $allowed, $extra): void {
            $quotation = $this->lock($quotation);
            $this->ensure($allowed($quotation));
            $quotation->update(['status' => $to, ...$extra]);
        });
    }

    private function lock(Quotation $quotation): Quotation
    {
        return Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();
    }

    private function ensure(bool $allowed): void
    {
        if (! $allowed) {
            throw ValidationException::withMessages(['status' => __('messages.quotations.not_allowed')]);
        }
    }
}
