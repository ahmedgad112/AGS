<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $code
 * @property int $user_id
 * @property EmploymentType $employment_type
 * @property Carbon|null $joined_on
 * @property string|null $salary
 * @property string|null $avatar_path
 * @property User $user
 */
class Employee extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    /** Hidden so it is never serialised by accident or copied into the audit log. */
    protected $hidden = ['salary'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['employment_type' => EmploymentType::class, 'joined_on' => 'date', 'salary' => 'decimal:2'];
    }
}
