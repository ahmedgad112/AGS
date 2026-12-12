<?php

namespace App\Models;

use App\Enums\ClientSource;
use App\Enums\ClientStatus;
use App\Enums\ClientType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $code
 * @property int|null $user_id
 * @property ClientType $type
 * @property string $name
 * @property string|null $company
 * @property string|null $email
 * @property ClientStatus $status
 * @property ClientSource|null $source
 * @property Carbon $registered_on
 * @property string|null $avatar_path
 * @property User|null $user
 */
class Client extends Model
{
    use Auditable, SoftDeletes;

    protected $guarded = ['id'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<ClientCommunication, $this> */
    public function communications(): HasMany
    {
        return $this->hasMany(ClientCommunication::class);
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
            'type' => ClientType::class,
            'status' => ClientStatus::class,
            'source' => ClientSource::class,
            'registered_on' => 'date',
        ];
    }
}
