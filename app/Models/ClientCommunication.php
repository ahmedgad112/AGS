<?php

namespace App\Models;

use App\Enums\CommunicationType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property CommunicationType $type
 * @property string $summary
 * @property Carbon $occurred_at
 */
class ClientCommunication extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => CommunicationType::class, 'occurred_at' => 'datetime'];
    }
}
