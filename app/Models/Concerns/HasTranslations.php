<?php

namespace App\Models\Concerns;

/** Reads `name_en` / `name_ar` style column pairs in the current language. */
trait HasTranslations
{
    public function translated(string $field): mixed
    {
        $value = $this->getAttribute("{$field}_".app()->getLocale());

        return blank($value) ? $this->getAttribute("{$field}_en") : $value;
    }
}
