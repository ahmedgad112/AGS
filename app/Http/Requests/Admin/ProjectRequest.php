<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Models\Partner;
use App\Models\Project;
use App\Rules\StaffAccount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return ! $project instanceof Project || Gate::allows('update', $project);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $text = ['nullable', 'string', 'max:20000'];
        $link = ['nullable', 'url:http,https', 'max:255'];
        $money = ['nullable', 'decimal:0,2', 'min:0', 'max:999999999999'];

        $project = $this->route('project');
        $currentPartner = $project instanceof Project ? $project->partner_id : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'client_id' => ['required', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            // An archived company can stay on its projects but cannot be newly chosen.
            'partner_id' => ['nullable', Rule::exists('partners', 'id')->where(fn ($query) => $query
                ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $currentPartner)))],
            'partner_commission_percent' => ['nullable', 'decimal:0,2', 'between:0,100'],
            'project_category_id' => ['nullable', Rule::exists('project_categories', 'id')],
            'manager_id' => ['nullable', new StaffAccount],
            'members' => ['nullable', 'array'],
            'members.*' => [new StaffAccount],
            'technologies' => ['nullable', 'array'],
            'technologies.*' => [Rule::exists('technologies', 'id')],
            'description' => $text,
            'requirements' => $text,
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'status_note' => ['nullable', 'string', 'max:500'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'start_on' => ['nullable', 'date'],
            'due_on' => ['nullable', 'date', 'after_or_equal:start_on'],
            'delivered_on' => ['nullable', 'date'],
            'contract_value' => $money,
            // Recorded money is in the project's currency, so it cannot change under it.
            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/', ...($project instanceof Project
                && ($project->invoices()->exists() || $project->payouts()->exists() || $project->expenses()->exists()) ? [Rule::in([$project->currency])] : [])],
            'internal_cost' => $money,
            'live_url' => $link,
            'staging_url' => $link,
            'repository_url' => $link,
            'internal_notes' => $text,
            'client_notes' => $text,
        ];
    }

    /**
     * Project columns the actor may write. Money needs the financial permission; an existing
     * project keeps its amounts when it is missing.
     *
     * @return array<string, mixed>
     */
    public function columns(): array
    {
        $columns = [
            'name', 'client_id', 'project_category_id', 'manager_id', 'description', 'requirements', 'priority',
            'start_on', 'due_on', 'delivered_on', 'live_url', 'staging_url', 'repository_url', 'internal_notes', 'client_notes',
        ];
        $financial = $this->user()->can(Permission::ProjectsFinancials->value);

        if ($financial) {
            $columns[] = 'internal_cost';
        }

        // Whoever creates the project records its agreed value.
        if ($financial || ! $this->route('project')) {
            $columns = [...$columns, 'contract_value', 'currency'];
        }

        return [...array_intersect_key($this->validated(), array_flip($columns)), ...$this->partnerColumns($financial)];
    }

    /**
     * Who brought the project. The percentage is typed only with the financial permission;
     * otherwise a newly chosen company's usual percentage applies.
     *
     * @return array<string, mixed>
     */
    private function partnerColumns(bool $financial): array
    {
        if (! $this->has('partner_id')) {
            return [];
        }

        $id = $this->validated('partner_id');

        if ($id === null) {
            return ['partner_id' => null, 'partner_commission_percent' => null];
        }

        if ($financial && $this->filled('partner_commission_percent')) {
            return ['partner_id' => $id, 'partner_commission_percent' => $this->validated('partner_commission_percent')];
        }

        $project = $this->route('project');

        if (! $financial && $project instanceof Project && $project->partner_id === (int) $id) {
            return [];
        }

        return [
            'partner_id' => $id,
            'partner_commission_percent' => Partner::withTrashed()->where('id', $id)->firstOrFail()->default_commission_percent,
        ];
    }
}
