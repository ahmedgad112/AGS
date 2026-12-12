<?php

namespace App\Services;

use App\Content\ContentTypes;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ContentService
{
    public function __construct(private MediaService $media) {}

    /** @param  array<string, mixed>  $data  Validated input for the given content type. */
    public function save(string $type, Model $record, array $data): void
    {
        $fields = ContentTypes::get($type)['fields'];
        $replaced = [];

        DB::transaction(function () use ($type, $record, $data, $fields, &$replaced): void {
            $relations = [];
            $gallery = [];

            foreach ($fields as $field) {
                foreach ($field->columns() as $column) {
                    $value = $data[$column] ?? null;

                    // Switches and ordering keep their value when a request leaves them out.
                    if (in_array($field->type, ['boolean', 'number'], true) && ! array_key_exists($column, $data)) {
                        continue;
                    }

                    match ($field->type) {
                        'image' => $value instanceof UploadedFile
                            ? [$replaced[] = $record->getAttribute($column), $record->setAttribute($column, $this->media->storeImage($value, $type)->id)]
                            : null,
                        'gallery' => $gallery[$column] = array_filter(Arr::wrap($value)),
                        'multiselect' => $relations[$column] = Arr::wrap($value),
                        'list' => $record->setAttribute($column, $this->lines((string) $value)),
                        'number' => $record->setAttribute($column, (int) $value),
                        'boolean' => $record->setAttribute($column, (bool) $value),
                        default => $record->setAttribute($column, $value),
                    };
                }
            }

            if (array_key_exists('slug', $data)) {
                $record->setAttribute('slug', $data['slug']);
            }

            $record->save();

            foreach ($relations as $relation => $ids) {
                $record->{$relation}()->sync($ids);
            }

            // Newly chosen gallery images replace the previous set; choosing none keeps it.
            foreach ($gallery as $relation => $files) {
                if ($files !== []) {
                    $previous = $record->{$relation}()->pluck('media.id')->all();
                    $record->{$relation}()->sync(array_map(fn (UploadedFile $file): int => $this->media->storeImage($file, $type)->id, $files));
                    $replaced = [...$replaced, ...$previous];
                }
            }
        });

        $this->discard($replaced);
    }

    public function delete(Model $record): void
    {
        // Soft-deleted records keep their images so they can be restored.
        $images = in_array(SoftDeletes::class, class_uses_recursive($record), true) ? [] : [$record->getAttribute('media_id')];

        $record->delete();
        $this->discard($images);
    }

    /** @param  array<int, mixed>  $mediaIds */
    private function discard(array $mediaIds): void
    {
        foreach (Media::query()->whereKey(array_filter($mediaIds))->get() as $media) {
            $this->media->delete($media);
        }
    }

    /** @return list<string> */
    private function lines(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $value) ?: []), fn (string $line): bool => $line !== ''));
    }
}
