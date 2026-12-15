<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An amount billed to a project's client. Issued invoices are cancelled, never edited or deleted.
 *
 * @property int $id
 * @property string|null $code
 * @property int $project_id
 * @property numeric-string $amount
 * @property numeric-string $paid_total
 * @property string $currency
 * @property Carbon $issued_on
 * @property Carbon|null $due_on
 * @property string|null $notes
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $published_at
 * @property array{elements: list<array<string, mixed>>}|null $design
 * @property string|null $cancel_reason
 */
class Invoice extends Model
{
    use Auditable;

    public const array STATUSES = ['unpaid', 'partial', 'paid', 'overdue', 'cancelled'];

    protected $guarded = ['id'];

    protected $attributes = ['paid_total' => '0.00'];

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    /** @return HasMany<InvoicePayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }

    /** @return numeric-string */
    public function remaining(): string
    {
        return $this->cancelled_at ? '0.00' : bcsub($this->amount, $this->paid_total, 2);
    }

    public function status(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'cancelled',
            bccomp($this->paid_total, $this->amount, 2) >= 0 => 'paid',
            $this->due_on !== null && $this->due_on->toDateString() < self::today() => 'overdue',
            bccomp($this->paid_total, '0', 2) > 0 => 'partial',
            default => 'unpaid',
        };
    }

    /**
     * The invoices that status() would give this name, so lists can be filtered in the database.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeWithStatus(Builder $query, string $status): void
    {
        if ($status === 'cancelled') {
            $query->whereNotNull('cancelled_at');

            return;
        }

        $query->whereNull('cancelled_at');

        if ($status === 'paid') {
            $query->whereColumn('paid_total', '>=', 'amount');

            return;
        }

        $query->whereColumn('paid_total', '<', 'amount');

        if ($status === 'overdue') {
            $query->whereDate('due_on', '<', self::today());

            return;
        }

        $query->where(fn (Builder $query) => $query->whereNull('due_on')->orWhereDate('due_on', '>=', self::today()))
            ->where('paid_total', $status === 'partial' ? '>' : '=', 0);
    }

    public static function today(): string
    {
        return today((string) config('app.business_timezone'))->toDateString();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_total' => 'decimal:2',
            'issued_on' => 'date',
            'due_on' => 'date',
            'cancelled_at' => 'datetime',
            'published_at' => 'datetime',
            'design' => 'array',
        ];
    }
}
