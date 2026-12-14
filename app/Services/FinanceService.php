<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\PartnerPayout;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every change to money runs in a transaction that locks the record it is measured against. */
class FinanceService
{
    /** @param  array<string, mixed>  $data */
    public function issue(Project $project, array $data): Invoice
    {
        return DB::transaction(function () use ($project, $data): Invoice {
            $invoice = Invoice::create([...$data, 'project_id' => $project->id, 'currency' => $project->currency]);
            $invoice->update(['code' => sprintf('INV-%05d', $invoice->id)]);

            return $invoice;
        });
    }

    /** @param  array<string, mixed>  $data */
    public function pay(Invoice $invoice, array $data): void
    {
        DB::transaction(function () use ($invoice, $data): void {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->ensureWithin((string) $data['amount'], $invoice->remaining());
            $invoice->payments()->create($data);
            $this->total($invoice);
        });
    }

    /**
     * Correct a payment. The audit log keeps what it said before.
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePayment(Invoice $invoice, InvoicePayment $payment, array $data): void
    {
        DB::transaction(function () use ($invoice, $payment, $data): void {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $payment->refresh();
            $this->ensureWithin((string) $data['amount'], bcadd($invoice->remaining(), $payment->amount, 2));
            $payment->update($data);
            $this->total($invoice);
        });
    }

    /** @param  array<string, mixed>  $data */
    public function updatePayout(Project $project, PartnerPayout $payout, array $data): void
    {
        DB::transaction(function () use ($project, $payout, $data): void {
            $project = Project::withTrashed()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $payout->refresh();
            $share = $this->share($project);
            $this->ensureWithin((string) $data['amount'], bcadd($share['remaining'] ?? '0.00', $payout->amount, 2));
            $payout->update($data);
        });
    }

    public function voidPayment(Invoice $invoice, InvoicePayment $payment, string $reason): void
    {
        DB::transaction(function () use ($invoice, $payment, $reason): void {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $payment->update(['voided_at' => now(), 'void_reason' => $reason]);
            $this->total($invoice);
        });
    }

    public function cancel(Invoice $invoice, string $reason): void
    {
        DB::transaction(function () use ($invoice, $reason): void {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($invoice->payments()->whereNull('voided_at')->exists()) {
                throw ValidationException::withMessages(['reason' => __('messages.invoices.has_payments')]);
            }

            $invoice->update(['cancelled_at' => now(), 'cancel_reason' => $reason]);
        });
    }

    /** @param  array<string, mixed>  $data */
    public function payOut(Project $project, array $data): void
    {
        DB::transaction(function () use ($project, $data): void {
            $project = Project::withTrashed()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $this->ensureWithin((string) $data['amount'], $this->share($project)['remaining'] ?? '0.00');
            $project->payouts()->create([...$data, 'partner_id' => $project->partner_id]);
        });
    }

    /**
     * What the referring company is due for a project, and how much of it has been paid.
     *
     * @return array{total: numeric-string, paid: numeric-string, remaining: numeric-string}|null
     */
    public function share(Project $project): ?array
    {
        $total = $project->commissionAmount();

        if ($project->partner_id === null || $total === null) {
            return null;
        }

        $paid = $this->sum($project->payouts
            ->where('partner_id', $project->partner_id)->whereNull('voided_at')->pluck('amount')->all());
        $remaining = bcsub($total, $paid, 2);

        return ['total' => $total, 'paid' => $paid, 'remaining' => bccomp($remaining, '0', 2) > 0 ? $remaining : '0.00'];
    }

    /**
     * What a project earns: its contract value, less the referring company's share and what was spent on it.
     *
     * @return array{value: numeric-string, share: numeric-string, expenses: numeric-string, profit: numeric-string}
     */
    public function profit(Project $project): array
    {
        $value = $project->contract_value ?? '0.00';
        $share = $project->commissionAmount() ?? '0.00';
        $expenses = $this->sum($project->expenses()->whereNull('voided_at')->pluck('amount')->map(
            fn (mixed $amount): string => (string) $amount,
        )->all());

        return ['value' => $value, 'share' => $share, 'expenses' => $expenses, 'profit' => bcsub(bcsub($value, $share, 2), $expenses, 2)];
    }

    /**
     * @param  array<mixed>  $amounts
     * @return numeric-string
     */
    public function sum(array $amounts): string
    {
        $total = '0.00';

        foreach ($amounts as $amount) {
            $total = bcadd($total, is_string($amount) && is_numeric($amount) ? $amount : '0', 2);
        }

        return $total;
    }

    /**
     * What a project's contract value has left to be billed, never below zero.
     *
     * @return numeric-string
     */
    public function unbilled(Project $project): string
    {
        $invoiced = $this->sum($project->invoices->whereNull('cancelled_at')->pluck('amount')->all());
        $left = bcsub($project->contract_value ?? '0', $invoiced, 2);

        return bccomp($left, '0', 2) > 0 ? $left : '0.00';
    }

    private function total(Invoice $invoice): void
    {
        $invoice->update(['paid_total' => $this->sum($invoice->payments()->whereNull('voided_at')->pluck('amount')->all())]);
    }

    private function ensureWithin(string $amount, string $remaining): void
    {
        if (! is_numeric($amount) || ! is_numeric($remaining) || bccomp($amount, $remaining, 2) > 0) {
            throw ValidationException::withMessages(['amount' => __('messages.invoices.too_much', ['amount' => $remaining])]);
        }
    }
}
