<?php

namespace App\Services;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Confidential uploads. They live on the private disk and are only streamed through guarded routes. */
class AttachmentService
{
    private const string DISK = 'local';

    public function store(Model $owner, UploadedFile $file, string $directory): Attachment
    {
        $path = $file->store("attachments/{$directory}", self::DISK);

        return Attachment::create([
            'attachable_type' => $owner->getMorphClass(),
            'attachable_id' => $owner->getKey(),
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'mime_type' => (string) $file->getMimeType(),
            'size' => $file->getSize(),
        ]);
    }

    public function download(Attachment $attachment): StreamedResponse
    {
        return Storage::disk(self::DISK)->download($attachment->path, $attachment->original_name);
    }

    public function delete(Attachment $attachment): void
    {
        Storage::disk(self::DISK)->delete($attachment->path);
        $attachment->delete();
    }
}
