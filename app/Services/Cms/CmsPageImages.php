<?php

namespace App\Services\Cms;

use App\Models\CmsPage;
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
 * Stores a page's social-sharing image. The upload is decoded and re-encoded
 * as a 1200x630 JPEG, which drops EXIF/GPS data and any payload hidden in the
 * original; the stored name is random, never the client's.
 */
final class CmsPageImages
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    /**
     * Replace the page's image and return the stored path.
     *
     * @throws ValidationException
     */
    public function replace(CmsPage $page, UploadedFile $file): string
    {
        try {
            $encoded = ImageManager::usingDriver(Driver::class)
                ->decodePath((string) $file->getRealPath())
                ->orient()
                ->cover(self::WIDTH, self::HEIGHT)
                ->encodeUsingFormat(Format::JPEG, quality: 85)
                ->toString();
        } catch (Throwable) {
            throw ValidationException::withMessages(['og_image' => [__('cms.image.unreadable')]]);
        }

        $path = 'cms/'.Str::lower(Str::random(40)).'.jpg';
        $this->disk()->put($path, $encoded, 'public');

        $this->delete($page->og_image_path);

        return $path;
    }

    /**
     * Delete a stored image (only paths this service created).
     */
    public function delete(?string $path): void
    {
        if ($path !== null && str_starts_with($path, 'cms/')) {
            $this->disk()->delete($path);
        }
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('varatiya.uploads.disk'));
    }
}
