<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExpenseCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExpenseRequest;
use App\Models\Attachment;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Project;
use App\Services\AttachmentService;
use App\Services\FinanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(private AttachmentService $attachments, private FinanceService $finance) {}

    public function index(Request $request): Response
    {
        $search = (string) $request->string('search');
        $category = ExpenseCategory::tryFrom((string) $request->string('category'));
        $project = $request->integer('project');

        $filtered = fn (): Builder => Expense::query()
            ->when($category, fn (Builder $query) => $query->where('category', $category))
            ->when($project, fn (Builder $query) => $query->where('project_id', $project))
            ->when($search !== '', fn (Builder $query) => $query->where('description', 'like', "%{$search}%"));

        $totals = [];

        foreach ($filtered()->whereNull('voided_at')->orderBy('currency')->get(['amount', 'currency'])->groupBy('currency') as $currency => $rows) {
            $totals[] = ['currency' => (string) $currency, 'total' => $this->finance->sum($rows->pluck('amount')->all())];
        }

        return Inertia::render('admin/expenses/Index', [
            'filters' => ['search' => $search, 'category' => $category->value ?? '', 'project' => $project ?: ''],
            'categories' => array_column(ExpenseCategory::cases(), 'value'),
            'totals' => $totals,
            'expenses' => $filtered()->with(['project', 'attachments'])->latest('spent_on')->latest('id')
                ->paginate(20)->withQueryString()
                ->through(fn (Expense $expense): array => [
                    'id' => $expense->id,
                    'amount' => $expense->amount,
                    'currency' => $expense->currency,
                    'spent_on' => $expense->spent_on->toDateString(),
                    'category' => $expense->category->value,
                    'description' => $expense->description,
                    'project_id' => $expense->project_id,
                    'project' => $expense->project?->getAttribute('name'),
                    'voided' => $expense->voided_at !== null,
                    'void_reason' => $expense->void_reason,
                    'receipt' => $expense->attachments->map(fn (Attachment $file): array => [
                        'id' => $file->id,
                        'name' => $file->original_name,
                    ])->first(),
                ]),
            'projects' => Project::latest('id')->get(['id', 'name', 'currency']),
            'today' => Invoice::today(),
        ]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        $expense = Expense::create([...$request->record(), 'user_id' => $request->user()->id]);
        $this->keepReceipt($request, $expense);
        $this->toast('saved');

        return back();
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        abort_unless($expense->voided_at === null, 404);
        $expense->update($request->record());
        $this->keepReceipt($request, $expense);
        $this->toast('saved');

        return back();
    }

    public function void(Request $request, Expense $expense): RedirectResponse
    {
        abort_unless($expense->voided_at === null, 404);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
        $expense->update(['voided_at' => now(), 'void_reason' => $reason]);
        $this->toast('voided');

        return back();
    }

    public function receipt(Expense $expense, Attachment $attachment): StreamedResponse
    {
        abort_unless($expense->attachments()->whereKey($attachment->id)->exists(), 404);

        return $this->attachments->download($attachment);
    }

    /** One receipt per expense: a new one replaces the old. */
    private function keepReceipt(ExpenseRequest $request, Expense $expense): void
    {
        $file = $request->file('receipt');

        if ($file === null) {
            return;
        }

        $old = $expense->attachments()->get();
        $this->attachments->store($expense, $file, 'expenses');
        $old->each(fn (Attachment $attachment) => $this->attachments->delete($attachment));
    }

    private function toast(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("messages.expenses.{$message}")]);
    }
}
