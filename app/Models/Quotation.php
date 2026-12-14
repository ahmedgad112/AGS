<?php

namespace App\Models;

use App\Enums\QuotationStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A price offered to a client, item by item. Only a draft can be changed.
 *
 * @property int $id
 * @property string|null $code
 * @property int $client_id
 * @property int|null $project_id
 * @property string $title
 * @property string $currency
 * @property numeric-string $total
 * @property Carbon|null $valid_until
 * @property string|null $notes
 * @property QuotationStatus $status
 * @property string|null $cancel_reason
 */
class Quotation extends Model
{
    use Auditable;

    public const array STATES = ['draft', 'sent', 'expired', 'accepted', 'rejected', 'cancelled'];

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'draft', 'total' => '0.00'];

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    /** @return HasMany<QuotationItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('id');
    }

    public function isExpired(): bool
    {
        return $this->status === QuotationStatus::Sent
            && $this->valid_until !== null && $this->valid_until->toDateString() < Invoice::today();
    }

    /** What the screens show: the stored status, or expired. */
    public function state(): string
    {
        return $this->isExpired() ? 'expired' : $this->status->value;
    }

    /**
     * The quotations that state() would give this name.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeInState(Builder $query, string $state): void
    {
        if ($state === 'expired') {
            $query->where('status', QuotationStatus::Sent)->whereDate('valid_until', '<', Invoice::today());

            return;
        }

        $query->where('status', $state);

        if ($state === 'sent') {
            $query->where(fn (Builder $query) => $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', Invoice::today()));
        }
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => QuotationStatus::class, 'total' => 'decimal:2', 'valid_until' => 'date'];
    }
}
