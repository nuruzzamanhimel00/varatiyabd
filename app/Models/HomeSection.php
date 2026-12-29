<?php

namespace App\Models;

use App\Enums\HomeSectionKey;
use App\Services\Cms\HomePage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * An admin's changes to one home page section. Read the page through {@see HomePage},
 * which fills every gap with the built-in text and pictures.
 *
 * @property int $id
 * @property HomeSectionKey $key
 * @property bool $is_visible
 * @property int $sort_order
 * @property array<string, mixed>|null $content
 * @property array<string, mixed>|null $settings
 * @property int|null $updated_by
 */
#[Fillable(['key', 'is_visible', 'sort_order', 'content', 'settings', 'updated_by'])]
class HomeSection extends Model
{
    protected static function booted(): void
    {
        static::saved(static fn () => HomePage::forget());
        static::deleted(static fn () => HomePage::forget());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => HomeSectionKey::class,
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
            'content' => 'array',
            'settings' => 'array',
        ];
    }
}
