<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Money paid to the company that referred a project. A mistake is voided with a reason, never deleted.
 *
 * @property int $id
 * @property int $project_id
 * @property int $partner_id
 * @property numeric-string $amount
 * @property Carbon $paid_on
 * @property PaymentMethod $method
 * @property string|null $note
 * @property Carbon|null $voided_at
 * @property string|null $void_reason
 */
class PartnerPayout extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_on' => 'date', 'method' => PaymentMethod::class, 'voided_at' => 'datetime'];
    }
}
