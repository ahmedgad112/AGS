<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

/** Public website imagery. Confidential files must never go through here. */
class MediaService
{
    private const string DISK = 'public';

    private const int MAX_SIDE = 1600;

    private const int THUMBNAIL_SIDE = 400;

    /** Store a validated image as WebP with a thumbnail, under a random name. */
    public function storeImage(UploadedFile $file, string $directory): Media
    {
        $manager = new ImageManager(new Driver);
        $image = $manager->decodePath($file->getRealPath())->scaleDown(self::MAX_SIDE, self::MAX_SIDE);
        $contents = $image->encode(new WebpEncoder(quality: 85))->toString();
        [$width, $height] = [$image->width(), $image->height()];
        $thumbnail = $image->scaleDown(self::THUMBNAIL_SIDE, self::THUMBNAIL_SIDE)->encode(new WebpEncoder(quality: 80))->toString();

        $name = Str::random(40);
        $path = "{$directory}/{$name}.webp";
        $thumbnailPath = "{$directory}/{$name}_thumb.webp";

        Storage::disk(self::DISK)->put($path, $contents);
        Storage::disk(self::DISK)->put($thumbnailPath, $thumbnail);

        return Media::create([
            'disk' => self::DISK,
            'path' => $path,
            'thumbnail_path' => $thumbnailPath,
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'mime_type' => 'image/webp',
            'size' => strlen($contents),
            'width' => $width,
            'height' => $height,
            'uploaded_by' => auth()->id(),
        ]);
    }

    public function delete(Media $media): void
    {
        Storage::disk($media->disk)->delete(array_values(array_filter([$media->path, $media->thumbnail_path])));
        $media->delete();
    }
}
