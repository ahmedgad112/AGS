<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MoneyRequest;
use App\Models\PartnerPayout;
use App\Models\Project;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PayoutController extends Controller
{
    public function store(MoneyRequest $request, Project $project, FinanceService $finance): RedirectResponse
    {
        $finance->payOut($project, $request->record());

        return $this->done('paid');
    }

    public function update(MoneyRequest $request, Project $project, PartnerPayout $payout, FinanceService $finance): RedirectResponse
    {
        abort_unless($payout->project_id === $project->id && $payout->voided_at === null
            && $payout->partner_id === $project->getAttribute('partner_id'), 404);
        $finance->updatePayout($project, $payout, $request->validated());

        return $this->done('updated');
    }

    public function void(Request $request, Project $project, PartnerPayout $payout): RedirectResponse
    {
        abort_unless($payout->project_id === $project->id && $payout->voided_at === null, 404);
        $payout->update([
            'voided_at' => now(),
            'void_reason' => $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'],
        ]);

        return $this->done('voided');
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("messages.invoices.{$message}")]);

        return back();
    }
}
