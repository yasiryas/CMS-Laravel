<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Media;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateMediaConversion implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $mediaId) {}

    public function handle(): void
    {
        $media = Media::query()->find($this->mediaId);

        if (! $media || ! $media->isImage() || ! function_exists('imagecreatefromstring')) {
            return;
        }

        $disk = Storage::disk($media->disk);
        $source = $disk->get($media->path);

        if ($source === null) {
            return;
        }

        try {
            $image = imagecreatefromstring($source);
        } catch (Throwable) {
            return;
        }

        if ($image === false) {
            return;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $maxWidth = 640;

        if ($width > $maxWidth) {
            $thumbnail = imagescale($image, $maxWidth);

            if ($thumbnail !== false) {
                $thumbPath = $this->thumbnailPath($media);
                $thumbWidth = imagesx($thumbnail);
                $this->writeImage($thumbnail, $thumbPath, $media->mime_type, $disk);
                imagedestroy($thumbnail);

                $media->update([
                    'conversions' => array_merge($media->conversions ?? [], [
                        'thumbnail' => [
                            'path' => $thumbPath,
                            'width' => $thumbWidth,
                            'height' => (int) round($height * ($maxWidth / $width)),
                        ],
                    ]),
                ]);
            }
        }

        imagedestroy($image);
    }

    private function thumbnailPath(Media $media): string
    {
        $directory = trim(dirname($media->path), '.');
        $directory = $directory === '' ? '' : $directory.'/';

        return $directory.'thumbs/'.$media->filename;
    }

    private function writeImage(\GdImage $image, string $path, string $mimeType, Filesystem $disk): void
    {
        ob_start();

        match ($mimeType) {
            'image/png' => imagepng($image),
            'image/gif' => imagegif($image),
            'image/webp' => imagewebp($image, null, 82),
            default => imagejpeg($image, null, 82),
        };

        $contents = ob_get_clean();

        if (is_string($contents)) {
            $disk->put($path, $contents);
        }
    }
}
