<?php

namespace App\Services\Cms;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Pictures of the home page. One is known by a name without size or extension:
 * `default/hero-dhaka` ships with the site (`public/images/home`, sources in CREDITS.json there),
 * `home/<random>` was uploaded by an admin. Uploads are decoded and re-encoded, never stored as sent.
 */
final class HomeImages
{
    public const WIDTHS = [640, 1024, 1600];

    /** Wide pictures (the hero) and card pictures: height for a width of 1600. */
    public const WIDE = 900;

    public const CARD = 1200;

    private const BUILT_IN = 'default/';

    private const UPLOADED = 'home/';

    /**
     * Store an upload in every width and return its name.
     *
     * @throws ValidationException
     */
    public function store(UploadedFile $file, int $height, string $field): string
    {
        $name = self::UPLOADED.Str::lower(Str::random(40));

        try {
            $encoded = [];

            foreach (self::WIDTHS as $width) {
                $encoded[$width] = ImageManager::usingDriver(Driver::class)
                    ->decodePath((string) $file->getRealPath())
                    ->orient()
                    ->cover($width, (int) round($height * $width / 1600))
                    ->encodeUsingFormat(Format::WEBP, quality: 78)
                    ->toString();
            }
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => [__('cms.image.unreadable')]]);
        }

        foreach ($encoded as $width => $bytes) {
            $this->disk()->put("{$name}-{$width}.webp", $bytes, 'public');
        }

        return $name;
    }

    /**
     * Delete an uploaded picture; built-in ones stay.
     */
    public function delete(string $name): void
    {
        if (preg_match('#^home/[a-z0-9]{40}$#', $name) !== 1) {
            return;
        }

        $this->disk()->delete(array_map(static fn (int $width): string => "{$name}-{$width}.webp", self::WIDTHS));
    }

    /**
     * Addresses of a picture, or null for an unknown name.
     *
     * @return array{src: string, srcset: string}|null
     */
    public function urls(?string $name): ?array
    {
        if ($name === null || preg_match('#^(default/[a-z0-9-]+|home/[a-z0-9]{40})$#', $name) !== 1) {
            return null;
        }

        $url = str_starts_with($name, self::BUILT_IN)
            ? static fn (int $width): string => '/images/home/'.substr($name, strlen(self::BUILT_IN))."-{$width}.webp"
            : fn (int $width): string => $this->disk()->url("{$name}-{$width}.webp");

        return [
            'src' => $url(1024),
            'srcset' => implode(', ', array_map(static fn (int $width): string => $url($width)." {$width}w", self::WIDTHS)),
        ];
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('varatiya.uploads.disk'));
    }
}
