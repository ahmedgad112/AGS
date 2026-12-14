<?php

namespace App\Http\Requests\Admin;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/** A new or corrected expense. The route's permission middleware guards it. */
class ExpenseRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $expense = $this->route('expense');
        // An expense already on an archived project can still be corrected.
        $current = $expense instanceof Expense ? $expense->project_id : null;

        return [
            'project_id' => ['nullable', Rule::exists('projects', 'id')->where(fn ($query) => $query
                ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $current)))],
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:999999999999'],
            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'spent_on' => ['required', 'date', 'before_or_equal:'.Invoice::today()],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'description' => ['required', 'string', 'max:500'],
            'receipt' => ['nullable', File::types(['pdf', 'png', 'jpg', 'jpeg', 'webp'])->max(10 * 1024)],
        ];
    }

    /**
     * An expense on a project is always in that project's currency.
     *
     * @return array<string, mixed>
     */
    public function record(): array
    {
        $data = $this->safe()->except('receipt');
        $data['project_id'] ??= null;

        if ($data['project_id'] !== null) {
            $data['currency'] = Project::withTrashed()->where('id', $data['project_id'])->firstOrFail()->currency;
        }

        return $data;
    }
}
