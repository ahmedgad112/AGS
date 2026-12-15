<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $to
 * @property string $subject
 * @property string $status
 * @property Carbon $created_at
 */
class EmailLog extends Model
{
    protected $guarded = ['id'];

    public static function record(string $to, string $subject, string $status): void
    {
        self::create(['to' => Str::limit($to, 250, ''), 'subject' => Str::limit($subject, 250, ''), 'status' => $status, 'user_id' => auth()->id()]);
    }

    /**
     * Who caused it to be sent, when someone signed in did.
     *
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
