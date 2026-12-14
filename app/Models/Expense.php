<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Money the company spent, on a project or on itself. A mistake is voided with a reason, never deleted.
 *
 * @property int $id
 * @property int|null $project_id
 * @property numeric-string $amount
 * @property string $currency
 * @property Carbon $spent_on
 * @property ExpenseCategory $category
 * @property string $description
 * @property Carbon|null $voided_at
 * @property string|null $void_reason
 */
class Expense extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    /** @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'spent_on' => 'date',
            'category' => ExpenseCategory::class,
            'voided_at' => 'datetime',
        ];
    }
}
