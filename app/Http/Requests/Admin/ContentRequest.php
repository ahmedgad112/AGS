<?php

namespace App\Http\Requests\Admin;

use App\Content\ContentTypes;
use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ContentRequest extends FormRequest
{
    private ?Model $record = null;

    private bool $resolved = false;

    /** The record being edited, or null when creating. */
    public function record(): ?Model
    {
        if (! $this->resolved) {
            $id = $this->route('id');
            $this->record = $id === null ? null : ContentTypes::get($this->type())['model']::query()->whereKey($id)->firstOrFail();
            $this->resolved = true;
        }

        return $this->record;
    }

    public function type(): string
    {
        return (string) $this->route('type');
    }

    protected function prepareForValidation(): void
    {
        $definition = ContentTypes::get($this->type());

        if (isset($definition['slug'])) {
            $source = (string) ($this->input('slug') ?: $this->input($definition['slug']));
            $this->merge(['slug' => Str::slug($source) ?: null]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $definition = ContentTypes::get($this->type());
        $table = (new $definition['model'])->getTable();
        $rules = [];

        foreach ($definition['fields'] as $field) {
            foreach ($field->columns() as $column) {
                $rules[$column] = $field->rules();
            }

            if ($field->type === 'gallery') {
                $rules["{$field->name}.*"] = ['image', 'mimes:png,jpg,jpeg,webp', 'max:4096'];
            }

            if ($field->type === 'multiselect') {
                $rules["{$field->name}.*"] = ['integer', Rule::in(array_keys(($field->options)()))];
            }
        }

        if (isset($definition['slug'])) {
            $rules['slug'] = ['required', 'string', 'max:255', Rule::unique($table, 'slug')->ignore($this->record())];
        }

        if ($this->type() === 'technologies') {
            $rules['name'][] = Rule::unique($table, 'name')->ignore($this->record());
        }

        if ($this->type() === 'sections') {
            $rules['key'][] = Rule::unique($table, 'key')->where('page', $this->input('page'))->ignore($this->record());
        }

        return $rules;
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $changes = $this->has('is_published') && $this->boolean('is_published') !== (bool) $this->record()?->getAttribute('is_published');

            if ($changes && $this->user()->cannot(Permission::ContentPublish->value)) {
                $validator->errors()->add('is_published', __('messages.content.cannot_publish'));
            }
        }];
    }
}
