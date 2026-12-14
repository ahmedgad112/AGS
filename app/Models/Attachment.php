<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * A confidential file on the private disk.
 *
 * @property int $id
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 */
class Attachment extends Model
{
    use Auditable;

    protected $guarded = ['id'];
}
