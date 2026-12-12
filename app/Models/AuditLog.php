<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'event', 'auditable_type', 'auditable_id', 'old_values', 'new_values', 'ip_address', 'impersonator_id'])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonator_id');
    }

    /** The real person behind the request, when they are signed in as someone else. */
    private static function actingBehind(): ?int
    {
        return request()->hasSession() ? request()->session()->get('impersonator_id') : null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array'];
    }

    /**
     * Something a person did that is not a change to one record: a visit, a sign-in, a download.
     *
     * @param  array<string, mixed>  $details  Never include secrets or form input.
     */
    public static function activity(string $event, array $details = [], ?int $userId = null): void
    {
        self::create([
            'user_id' => $userId ?? auth()->id(),
            'event' => $event,
            'auditable_type' => 'Activity',
            'auditable_id' => null,
            'new_values' => $details === [] ? null : $details,
            'ip_address' => request()->ip(),
            'impersonator_id' => self::actingBehind(),
        ]);
    }

    /**
     * Write one entry. Callers must not pass secret values.
     *
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public static function record(Model $subject, string $event, ?array $old = null, ?array $new = null): void
    {
        self::create([
            'user_id' => auth()->id(),
            'event' => $event,
            'auditable_type' => $subject->getMorphClass(),
            'auditable_id' => $subject->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => request()->ip(),
            'impersonator_id' => self::actingBehind(),
        ]);
    }
}
