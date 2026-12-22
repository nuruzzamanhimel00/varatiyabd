<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyImage;
use finfo;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Validates, re-encodes and stores listing photos.
 *
 * Every upload is decoded and re-encoded (WebP), which drops EXIF/GPS data and
 * any active content hidden in the original file. Files get random,
 * non-guessable names under `properties/{id}/` on the configured uploads disk.
 */
final class PropertyImageService
{
    public const MIN_WIDTH = 400;

    public const MIN_HEIGHT = 300;

    /** Upper bound on decoded pixels so a decompression bomb cannot exhaust memory. */
    public const MAX_PIXELS = 12_000_000;

    /** @var array<string, string> */
    private const MIME_TO_EXTENSION = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private ?ImageManager $manager = null;

    /**
     * Validate and store one uploaded photo; the first photo becomes the cover.
     *
     * @throws ValidationException
     */
    public function store(Property $property, UploadedFile $file): PropertyImage
    {
        $this->assertAcceptable($property, $file);

        try {
            $image = $this->manager()->decodePath((string) $file->getRealPath());
            $image->orient()->scaleDown(width: $this->config('max_width'));

            $width = $image->width();
            $height = $image->height();
            $main = $image->encode(new WebpEncoder(quality: $this->config('quality')))->toString();
            $thumb = $image->scaleDown(width: $this->config('thumb_width'))
                ->encode(new WebpEncoder(quality: $this->config('quality')))
                ->toString();
        } catch (Throwable) {
            throw $this->invalid(__('properties.images.unreadable'));
        }

        $disk = $this->disk();
        $name = Str::lower(Str::random(40));
        $path = "properties/{$property->id}/{$name}.webp";
        $thumbPath = "properties/{$property->id}/thumbs/{$name}.webp";

        $disk->put($path, $main, 'public');
        $disk->put($thumbPath, $thumb, 'public');

        try {
            return DB::transaction(function () use ($property, $path, $thumbPath, $width, $height): PropertyImage {
                $hasCover = $property->images()->where('is_cover', true)->exists();
                $nextOrder = ((int) $property->images()->max('sort_order')) + 1;

                return $property->images()->create([
                    'path' => $path,
                    'thumb_path' => $thumbPath,
                    'is_cover' => ! $hasCover,
                    'sort_order' => $nextOrder,
                    'width' => $width,
                    'height' => $height,
                ]);
            });
        } catch (Throwable $exception) {
            $disk->delete([$path, $thumbPath]);

            throw $exception;
        }
    }

    /**
     * Delete a photo and its files. A deleted cover is replaced by the first remaining photo.
     */
    public function delete(PropertyImage $image): void
    {
        $property = $image->property;
        $wasCover = $image->is_cover;
        $paths = array_filter([$image->path, $image->thumb_path, $image->webp_path]);

        DB::transaction(function () use ($image, $property, $wasCover): void {
            $image->delete();

            if ($wasCover) {
                $property->images()->first()?->forceFill(['is_cover' => true])->save();
            }
        });

        $prefix = "properties/{$property->id}/";
        $disk = $this->disk();

        foreach ($paths as $path) {
            if (str_starts_with($path, $prefix)) {
                $disk->delete($path);
            }
        }
    }

    /**
     * Delete every stored file of a listing (all photos and thumbnails live
     * under `properties/{id}/`); used when the listing is permanently removed.
     */
    public function purgeFiles(Property $property): void
    {
        $this->disk()->deleteDirectory("properties/{$property->id}");
    }

    /**
     * Apply a new order; `$orderedIds` must be exactly the listing's photo ids.
     *
     * @param  list<int>  $orderedIds
     */
    public function reorder(Property $property, array $orderedIds): void
    {
        DB::transaction(function () use ($property, $orderedIds): void {
            foreach ($orderedIds as $position => $id) {
                $property->images()->whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });
    }

    public function makeCover(Property $property, PropertyImage $image): void
    {
        DB::transaction(function () use ($property, $image): void {
            $property->images()->where('is_cover', true)->update(['is_cover' => false]);
            $property->images()->whereKey($image->id)->update(['is_cover' => true]);
        });
    }

    /**
     * Public URLs for a stored photo.
     *
     * @return array{url: string, thumb_url: string}
     */
    public function urls(PropertyImage $image): array
    {
        $disk = $this->disk();

        return [
            'url' => $disk->url($image->path),
            'thumb_url' => $disk->url($image->thumb_path),
        ];
    }

    /**
     * Upload limits for the UI.
     *
     * @return array{max_count: int, max_kb: int, mimes: list<string>, min_width: int, min_height: int}
     */
    public function limits(): array
    {
        return [
            'max_count' => $this->config('max_count'),
            'max_kb' => $this->config('max_kb'),
            'mimes' => $this->config('mimes'),
            'min_width' => self::MIN_WIDTH,
            'min_height' => self::MIN_HEIGHT,
        ];
    }

    /**
     * @throws ValidationException
     */
    private function assertAcceptable(Property $property, UploadedFile $file): void
    {
        if (! $file->isValid() || $file->getRealPath() === false) {
            throw $this->invalid(__('properties.images.unreadable'));
        }

        if ($file->getSize() > $this->config('max_kb') * 1024) {
            throw $this->invalid(__('properties.images.too_large', ['max' => intdiv($this->config('max_kb'), 1024)]));
        }

        if ($property->images()->count() >= $this->config('max_count')) {
            throw $this->invalid(__('properties.images.too_many', ['max' => $this->config('max_count')]));
        }

        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file((string) $file->getRealPath());
        $extension = self::MIME_TO_EXTENSION[$mime] ?? null;

        if ($extension === null || ! $this->extensionAllowed($extension)) {
            throw $this->invalid(__('properties.images.wrong_type'));
        }

        $size = @getimagesize((string) $file->getRealPath());

        if ($size === false) {
            throw $this->invalid(__('properties.images.unreadable'));
        }

        if ($size[0] < self::MIN_WIDTH || $size[1] < self::MIN_HEIGHT) {
            throw $this->invalid(__('properties.images.too_small', ['width' => self::MIN_WIDTH, 'height' => self::MIN_HEIGHT]));
        }

        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            throw $this->invalid(__('properties.images.too_many_pixels'));
        }
    }

    private function extensionAllowed(string $extension): bool
    {
        $allowed = array_map('strtolower', $this->config('mimes'));

        return in_array($extension, $allowed, true)
            || ($extension === 'jpg' && in_array('jpeg', $allowed, true));
    }

    private function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages(['images' => $message]);
    }

    private function manager(): ImageManager
    {
        return $this->manager ??= new ImageManager(new Driver);
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('varatiya.uploads.disk'));
    }

    /**
     * @return ($key is 'mimes' ? list<string> : int)
     */
    private function config(string $key): array|int
    {
        return config("varatiya.uploads.images.{$key}");
    }
}
