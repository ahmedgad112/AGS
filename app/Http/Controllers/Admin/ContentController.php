<?php

namespace App\Http\Controllers\Admin;

use App\Content\ContentTypes;
use App\Content\Field;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContentRequest;
use App\Models\Media;
use App\Services\ContentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ContentController extends Controller
{
    public function __construct(private ContentService $content) {}

    public function index(string $type): Response
    {
        $definition = ContentTypes::get($type);
        $title = $definition['title'];
        $translated = collect($definition['fields'])->contains(fn (Field $field): bool => $field->name === $title && $field->translated);
        $locale = app()->getLocale();

        return Inertia::render('admin/content/Index', [
            'type' => $type,
            'types' => array_keys(ContentTypes::all()),
            'records' => $definition['model']::query()->orderBy('sort_order')->orderBy('id')->paginate(20)
                ->through(fn (Model $record): array => [
                    'id' => $record->getKey(),
                    'title' => $translated
                        ? ($record->getAttribute("{$title}_{$locale}") ?: $record->getAttribute("{$title}_en"))
                        : $record->getAttribute($title),
                    'is_published' => (bool) $record->getAttribute('is_published'),
                    'preview' => $this->previewUrl($type, $record),
                    'can_delete' => ! $record->getAttribute('is_published') || Gate::allows(Permission::ContentPublish->value),
                ]),
        ]);
    }

    public function create(string $type): Response
    {
        return $this->form($type);
    }

    public function edit(string $type, int $id): Response
    {
        return $this->form($type, ContentTypes::get($type)['model']::query()->findOrFail($id));
    }

    public function store(ContentRequest $request, string $type): RedirectResponse
    {
        $this->content->save($type, new (ContentTypes::get($type)['model']), $request->validated());

        return $this->done($type, 'saved');
    }

    public function update(ContentRequest $request, string $type, int $id): RedirectResponse
    {
        /** @var Model $record */
        $record = $request->record();
        $this->content->save($type, $record, $request->validated());

        return $this->done($type, 'saved');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $record = ContentTypes::get($type)['model']::query()->findOrFail($id);

        // Taking live content down is a publishing decision too.
        if ($record->getAttribute('is_published')) {
            Gate::authorize(Permission::ContentPublish->value);
        }

        $this->content->delete($record);

        return $this->done($type, 'deleted');
    }

    private function form(string $type, ?Model $record = null): Response
    {
        $fields = ContentTypes::get($type)['fields'];
        $values = [];

        foreach ($fields as $field) {
            foreach ($field->columns() as $column) {
                $values[$column] = $this->value($field, $column, $record);
            }
        }

        return Inertia::render('admin/content/Form', [
            'type' => $type,
            'id' => $record?->getKey(),
            'fields' => array_map(fn (Field $field): array => [
                'name' => $field->name,
                'type' => $field->type,
                'translated' => $field->translated,
                'required' => $field->required,
                'options' => $field->options
                    ? collect(($field->options)())->map(fn (string $label, int|string $value): array => ['value' => $value, 'label' => $label])->values()->all()
                    : null,
            ], $fields),
            'values' => $values,
            'icons' => ContentTypes::ICONS,
        ]);
    }

    private function value(Field $field, string $column, ?Model $record): mixed
    {
        if ($field->type === 'multiselect') {
            return $record ? $record->{$column}->pluck('id')->all() : [];
        }

        if ($field->type === 'gallery') {
            return $record ? $record->{$column}->map(fn (Media $media): string => $media->url())->all() : [];
        }

        if ($field->type === 'image') {
            return Media::query()->whereKey($record?->getAttribute($column))->first()?->url();
        }

        $value = $record?->getAttribute($column);

        return match ($field->type) {
            'list' => implode("\n", $value ?? []),
            'boolean' => (bool) ($value ?? $column === 'in_footer'),
            'number' => (int) ($value ?? 0),
            'date' => $value?->format('Y-m-d') ?? '',
            default => $value ?? '',
        };
    }

    private function previewUrl(string $type, Model $record): ?string
    {
        $route = ['services' => 'site.services.show', 'portfolio' => 'site.portfolio.show', 'pages' => 'site.pages.show'][$type] ?? null;

        return $route ? route($route, $record->getAttribute('slug')) : null;
    }

    private function done(string $type, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("messages.content.{$message}")]);

        return to_route('admin.content.index', $type);
    }
}
