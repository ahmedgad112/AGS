<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Profile pictures are personal data, so they live on the private disk. */
class AvatarService
{
    private const string DISK = 'local';

    private const int SIDE = 320;

    /** Store a square WebP copy and remove the one it replaces. */
    public function replace(?string $previous, UploadedFile $file): string
    {
        $image = (new ImageManager(new Driver))->decodePath($file->getRealPath())->coverDown(self::SIDE, self::SIDE);
        $path = 'avatars/'.Str::random(40).'.webp';

        Storage::disk(self::DISK)->put($path, $image->encode(new WebpEncoder(quality: 85))->toString());

        if ($previous) {
            Storage::disk(self::DISK)->delete($previous);
        }

        return $path;
    }

    public function response(?string $path): StreamedResponse
    {
        abort_unless($path !== null && Storage::disk(self::DISK)->exists($path), 404);

        return Storage::disk(self::DISK)->response($path);
    }
}
