<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A company that brings in projects for a share of their value.
 *
 * @property int $id
 * @property string $name
 * @property string|null $phone
 * @property string|null $default_commission_percent
 * @property string|null $notes
 */
class Partner extends Model
{
    use Auditable, SoftDeletes;

    protected $guarded = ['id'];

    /** Money terms stay out of serialised output and the audit log. */
    protected $hidden = ['default_commission_percent'];

    protected function casts(): array
    {
        return ['default_commission_percent' => 'decimal:2'];
    }
}
