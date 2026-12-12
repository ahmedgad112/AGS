<?php

namespace App\Content;

use Closure;

/** One input of a content type. A translated field maps to `name_en` and `name_ar`. */
final class Field
{
    public bool $translated = false;

    public bool $required = false;

    /** @var (Closure(): array<int|string, string>)|null */
    public ?Closure $options = null;

    private function __construct(public readonly string $name, public readonly string $type) {}

    /** @param  string  $type  text, textarea, url, date, number, boolean, icon, image, gallery, list, select or multiselect */
    public static function make(string $name, string $type = 'text'): self
    {
        return new self($name, $type);
    }

    public function translated(): self
    {
        $this->translated = true;

        return $this;
    }

    public function required(): self
    {
        $this->required = true;

        return $this;
    }

    /** @param  Closure(): array<int|string, string>  $options */
    public function options(Closure $options): self
    {
        $this->options = $options;

        return $this;
    }

    /** @return list<string> */
    public function columns(): array
    {
        return $this->translated ? ["{$this->name}_en", "{$this->name}_ar"] : [$this->name];
    }

    public function isUpload(): bool
    {
        return in_array($this->type, ['image', 'gallery'], true);
    }

    /** @return array<int, mixed> */
    public function rules(): array
    {
        $presence = $this->required ? 'required' : 'nullable';
        $image = ['image', 'mimes:png,jpg,jpeg,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'];

        return match ($this->type) {
            'textarea', 'list' => [$presence, 'string', 'max:20000'],
            'url' => [$presence, 'url:http,https', 'max:255'],
            'date' => [$presence, 'date'],
            'number' => ['sometimes', 'required', 'integer', 'min:0', 'max:100000'],
            'boolean' => ['sometimes', 'required', 'boolean'],
            'icon' => [$presence, 'string', 'in:'.implode(',', ContentTypes::ICONS)],
            'image' => ['nullable', ...$image],
            'gallery' => ['nullable', 'array', 'max:12'],
            'select' => [$presence, 'in:'.implode(',', array_keys(($this->options)()))],
            'multiselect' => ['nullable', 'array'],
            default => [$presence, 'string', 'max:255'],
        };
    }
}
