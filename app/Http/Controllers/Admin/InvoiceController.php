<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MoneyRequest;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Project;
use App\Services\FinanceService;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function __construct(private FinanceService $finance) {}

    public function index(Request $request): Response
    {
        $search = (string) $request->string('search');
        $status = (string) $request->string('status');
        $status = in_array($status, Invoice::STATUSES, true) ? $status : '';

        return Inertia::render('admin/invoices/Index', [
            'filters' => ['search' => $search, 'status' => $status],
            'statuses' => Invoice::STATUSES,
            'invoices' => Invoice::with('project.client')
                ->when($status, fn (Builder $query) => $query->withStatus($status))
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('code', 'like', "%{$search}%")
                    ->orWhereHas('project', fn (Builder $query) => $query->where('name', 'like', "%{$search}%")
                        ->orWhereHas('client', fn (Builder $query) => $query->where('name', 'like', "%{$search}%")))))
                ->latest('id')->paginate(20)->withQueryString()
                ->through(fn (Invoice $invoice): array => $this->row($invoice)),
            'totals' => $this->totals(),
            'shares' => $request->user()->can(Permission::ProjectsFinancials->value) ? $this->shares() : [],
        ]);
    }

    public function create(Request $request): Response
    {
        $only = $request->integer('project');

        return Inertia::render('admin/invoices/Form', [
            'projects' => Project::with(['client', 'invoices'])
                ->when($only, fn (Builder $query) => $query->whereKey($only))
                ->latest('id')->get()
                ->map(fn (Project $project): array => [
                    'id' => $project->id,
                    'name' => $project->name.' — '.$project->client?->getAttribute('name'),
                    'currency' => $project->currency,
                    'remaining' => $this->finance->unbilled($project),
                ]),
            'today' => Invoice::today(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'project_id' => ['required', Rule::exists('projects', 'id')->whereNull('deleted_at')],
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:999999999999'],
            'issued_on' => ['required', 'date'],
            'due_on' => ['nullable', 'date', 'after_or_equal:issued_on'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $invoice = $this->finance->issue(Project::where('id', $data['project_id'])->firstOrFail(), $data);
        $this->toast('issued');

        return to_route('admin.invoices.show', $invoice);
    }

    public function show(Invoice $invoice): Response
    {
        $invoice->load('project.client');

        return Inertia::render('admin/invoices/Show', [
            'invoice' => [
                ...$this->row($invoice),
                'project_id' => $invoice->project_id,
                'issued_on' => $invoice->issued_on->toDateString(),
                'notes' => $invoice->notes,
                'cancel_reason' => $invoice->cancel_reason,
            ],
            'payments' => $invoice->payments()->latest('paid_on')->latest('id')->get()
                ->map(fn (InvoicePayment $payment): array => [
                    'id' => $payment->id,
                    'amount' => $payment->amount,
                    'paid_on' => $payment->paid_on->toDateString(),
                    'method' => $payment->method->value,
                    'note' => $payment->note,
                    'voided' => $payment->voided_at !== null,
                    'void_reason' => $payment->void_reason,
                ]),
            'methods' => array_column(PaymentMethod::cases(), 'value'),
            'today' => Invoice::today(),
        ]);
    }

    /** The paper the client receives: nothing about referral companies or voided records. */
    public function paper(Invoice $invoice, SettingsService $settings): Response
    {
        $invoice->load('project.client');
        $client = $invoice->project?->client;
        $both = fn (string $key): array => ['ar' => $settings->get("{$key}_ar"), 'en' => $settings->get("{$key}_en")];

        return Inertia::render('admin/invoices/Print', [
            'invoice' => [
                ...$this->row($invoice),
                'issued_on' => $invoice->issued_on->toDateString(),
                'notes' => $invoice->notes,
            ],
            'client' => [
                'name' => $client?->getAttribute('name'),
                'company' => $client?->getAttribute('company'),
                'phone' => $client?->getAttribute('phone'),
                'email' => $client?->getAttribute('email'),
                'address' => $client?->getAttribute('address'),
            ],
            'payments' => $invoice->payments()->whereNull('voided_at')->orderBy('paid_on')->orderBy('id')->get()
                ->map(fn (InvoicePayment $payment): array => [
                    'id' => $payment->id,
                    'amount' => $payment->amount,
                    'paid_on' => $payment->paid_on->toDateString(),
                    'method' => $payment->method->value,
                ]),
            'issuer' => [
                'name' => $both('company_name'),
                'address' => $both('address'),
                'email' => $settings->get('email'),
                'phone' => $settings->get('phone'),
                'logo' => $settings->branding()['logo'],
            ],
        ]);
    }

    public function cancel(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->finance->cancel($invoice, $this->reason($request));
        $this->toast('cancelled');

        return back();
    }

    public function pay(MoneyRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->finance->pay($invoice, $request->record());
        $this->toast('paid');

        return back();
    }

    public function updatePayment(MoneyRequest $request, Invoice $invoice, InvoicePayment $payment): RedirectResponse
    {
        abort_unless($payment->invoice_id === $invoice->id && $payment->voided_at === null, 404);
        $this->finance->updatePayment($invoice, $payment, $request->validated());
        $this->toast('updated');

        return back();
    }

    public function void(Request $request, Invoice $invoice, InvoicePayment $payment): RedirectResponse
    {
        abort_unless($payment->invoice_id === $invoice->id && $payment->voided_at === null, 404);
        $this->finance->voidPayment($invoice, $payment, $this->reason($request));
        $this->toast('voided');

        return back();
    }

    private function reason(Request $request): string
    {
        return (string) $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
    }

    /** @return array<string, mixed> */
    private function row(Invoice $invoice): array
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
        ];
    }

    /**
     * One line per currency: amounts in different currencies are never added together.
     *
     * @return list<array{currency: string, total: string, paid: string, remaining: string}>
     */
    private function totals(): array
    {
        $totals = [];

        foreach (Invoice::whereNull('cancelled_at')->orderBy('currency')->get()->groupBy('currency') as $currency => $invoices) {
            $total = $this->finance->sum($invoices->pluck('amount')->all());
            $paid = $this->finance->sum($invoices->pluck('paid_total')->all());
            $totals[] = ['currency' => (string) $currency, 'total' => $total, 'paid' => $paid, 'remaining' => bcsub($total, $paid, 2)];
        }

        return $totals;
    }

    /**
     * Referred projects whose company is still owed something.
     *
     * @return list<array<string, mixed>>
     */
    private function shares(): array
    {
        $shares = [];

        foreach (Project::with(['partner', 'payouts'])->whereNotNull('partner_id')->latest('id')->get() as $project) {
            $share = $this->finance->share($project);

            if ($share && bccomp($share['remaining'], '0', 2) > 0) {
                $shares[] = [
                    ...$share,
                    'project_id' => $project->id,
                    'project' => $project->name,
                    'partner' => $project->partner?->getAttribute('name'),
                    'currency' => $project->currency,
                ];
            }
        }

        return $shares;
    }

    private function toast(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("messages.invoices.{$message}")]);
    }
}
