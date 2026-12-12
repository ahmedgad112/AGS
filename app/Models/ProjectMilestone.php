<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $project_id
 * @property string $title
 * @property int $weight
 * @property int $progress
 * @property Carbon|null $due_on
 * @property bool $client_visible
 */
class ProjectMilestone extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    /** @return HasMany<Task, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'milestone_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'start_on' => 'date',
            'due_on' => 'date',
            'client_visible' => 'boolean',
            'weight' => 'integer',
            'progress' => 'integer',
        ];
    }
}
