<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class PageSection extends Model
{
    use Auditable, HasTranslations;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'items_en' => 'array',
            'items_ar' => 'array',
        ];
    }
}
