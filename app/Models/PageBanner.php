<?php

namespace App\Models;

use App\Enums\PageBannerKey;
use App\Services\Cms\PageBanners;
use Database\Factories\PageBannerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An admin's changes to the banner of one public page. Read banners through {@see PageBanners},
 * which fills every gap with the built-in text and drawing.
 *
 * @property int $id
 * @property PageBannerKey $key
 * @property bool $is_visible
 * @property array<string, mixed>|null $title
 * @property array<string, mixed>|null $subtitle
 * @property string|null $art
 * @property string|null $image
 * @property int|null $updated_by
 */
#[Fillable(['key', 'is_visible', 'title', 'subtitle', 'art', 'image', 'updated_by'])]
class PageBanner extends Model
{
    /** @use HasFactory<PageBannerFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(static fn () => PageBanners::forget());
        static::deleted(static fn () => PageBanners::forget());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => PageBannerKey::class,
            'is_visible' => 'boolean',
            'title' => 'array',
            'subtitle' => 'array',
        ];
    }
}
