<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A confidential file on the private disk.
 *
 * @property int $id
 * @property string $path
 * @property string $original_name
 */
class Attachment extends Model
{
    protected $guarded = ['id'];
}
