<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $code
 * @property string $name
 * @property int $client_id
 * @property int|null $manager_id
 * @property ProjectStatus $status
 * @property Priority $priority
 * @property int $progress
 * @property int|null $progress_override
 * @property numeric-string|null $contract_value
 * @property string $currency
 * @property string|null $internal_cost
 * @property int|null $partner_id
 * @property numeric-string|null $partner_commission_percent
 * @property Carbon|null $start_on
 * @property Carbon|null $due_on
 * @property Carbon|null $delivered_on
 */
class Project extends Model
{
    use Auditable, SoftDeletes;

    protected $guarded = ['id'];

    /** Hidden so it is never serialised by accident or copied into the audit log. */
    protected $hidden = ['internal_cost', 'partner_commission_percent'];

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class)->withTrashed();
    }

    /**
     * The referring company's share of the contract value, rounded to the cent.
     *
     * @return numeric-string|null
     */
    public function commissionAmount(): ?string
    {
        if ($this->contract_value === null || $this->partner_commission_percent === null) {
            return null;
        }

        $exact = bcdiv(bcmul($this->contract_value, $this->partner_commission_percent, 4), '100', 6);

        return bcadd($exact, '0.005', 2);
    }

    public function netAmount(): ?string
    {
        $commission = $this->commissionAmount();

        if ($commission === null || $this->contract_value === null) {
            return null;
        }

        return bcsub($this->contract_value, $commission, 2);
    }

    /** @return BelongsTo<ProjectCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'project_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members');
    }

    /** @return BelongsToMany<Technology, $this> */
    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class, 'project_technologies');
    }

    /** @return HasMany<ProjectMilestone, $this> */
    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class);
    }

    /** @return HasMany<Task, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** @return HasMany<Expense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /** @return HasMany<PartnerPayout, $this> */
    public function payouts(): HasMany
    {
        return $this->hasMany(PartnerPayout::class);
    }

    /** @return HasMany<ProjectUpdate, $this> */
    public function updates(): HasMany
    {
        return $this->hasMany(ProjectUpdate::class);
    }

    /** @return HasMany<ProjectStatusHistory, $this> */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(ProjectStatusHistory::class);
    }

    /** @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Only the projects this person may open.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->can(Permission::ProjectsViewAll->value)) {
            return;
        }

        $query->when(! $user->can(Permission::ProjectsView->value), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->where(fn (Builder $query) => $query
                ->where('manager_id', $user->id)
                ->orWhereHas('members', fn (Builder $query) => $query->whereKey($user->id)));
    }

    public function involves(User $user): bool
    {
        return $this->manager_id === $user->id || $this->members()->whereKey($user->id)->exists();
    }

    /** @param  Builder<$this>  $query */
    public function scopeOverdue(Builder $query): void
    {
        $query->whereDate('due_on', '<', today(config('app.business_timezone'))->toDateString())
            ->whereNotIn('status', [ProjectStatus::Completed, ProjectStatus::Cancelled]);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'priority' => Priority::class,
            'start_on' => 'date',
            'due_on' => 'date',
            'delivered_on' => 'date',
            'contract_value' => 'decimal:2',
            'internal_cost' => 'decimal:2',
            'partner_commission_percent' => 'decimal:2',
            'progress' => 'integer',
            'progress_override' => 'integer',
        ];
    }
}
