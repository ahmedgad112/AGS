<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property string $disk
 * @property string $path
 * @property string|null $thumbnail_path
 */
#[Fillable(['disk', 'path', 'thumbnail_path', 'original_name', 'mime_type', 'size', 'width', 'height', 'uploaded_by'])]
class Media extends Model
{
    use Auditable;

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }
}
