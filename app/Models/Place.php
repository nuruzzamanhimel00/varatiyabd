<?php

namespace App\Models;

use App\Enums\PlaceCategory;
use App\Enums\PlaceSource;
use App\Enums\PlaceStatus;
use Carbon\CarbonImmutable;
use Database\Factories\PlaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A landmark in the application's own place database (school, hospital,
 * market, station ...). Only `verified` + `is_public` places are shown to the
 * public ({@see self::scopePubliclyVisible()}); archiving is a status.
 *
 * @property int $id
 * @property string|null $name_bn
 * @property string|null $name_en
 * @property string $slug
 * @property PlaceCategory $category
 * @property string|null $address
 * @property float $latitude
 * @property float $longitude
 * @property int|null $district_id
 * @property int|null $upazila_id
 * @property int|null $area_id
 * @property PlaceSource $source
 * @property string|null $source_note
 * @property string|null $submitter_note
 * @property PlaceStatus $status
 * @property bool $is_public
 * @property string|null $rejection_reason
 * @property int|null $submitted_by
 * @property int|null $verified_by
 * @property CarbonImmutable|null $verified_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'name_bn',
    'name_en',
    'slug',
    'category',
    'address',
    'latitude',
    'longitude',
    'district_id',
    'upazila_id',
    'area_id',
    'source',
    'source_note',
    'submitter_note',
    'status',
    'is_public',
    'rejection_reason',
    'submitted_by',
    'verified_by',
    'verified_at',
])]
class Place extends Model
{
    /** @use HasFactory<PlaceFactory> */
    use HasFactory;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'category' => PlaceCategory::class,
            'source' => PlaceSource::class,
            'status' => PlaceStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'is_public' => 'boolean',
            'verified_at' => 'immutable_datetime',
        ];
    }

    /**
     * Places the public may see and search near: verified and switched on.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where($query->qualifyColumn('status'), PlaceStatus::Verified->value)
            ->where($query->qualifyColumn('is_public'), true);
    }

    /**
     * Rows inside a latitude / longitude box.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithinBounds(Builder $query, float $minLat, float $maxLat, float $minLng, float $maxLng): Builder
    {
        return $query
            ->whereBetween($query->qualifyColumn('latitude'), [$minLat, $maxLat])
            ->whereBetween($query->qualifyColumn('longitude'), [$minLng, $maxLng]);
    }

    /**
     * Rows whose Bangla or English name contains the text (case-insensitive
     * on both MySQL and SQLite; `%`, `_` and `!` in the text match literally).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeNameContains(Builder $query, string $text): Builder
    {
        $pattern = '%'.self::escapeLike($text).'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            $inner->whereRaw("places.name_en LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("places.name_bn LIKE ? ESCAPE '!'", [$pattern]);
        });
    }

    /**
     * Escape `!`, `%` and `_` for a `LIKE ... ESCAPE '!'` pattern.
     */
    public static function escapeLike(string $text): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);
    }

    /**
     * The name in the given locale, falling back to the other language.
     */
    public function displayName(string $locale): string
    {
        $primary = $locale === 'bn' ? $this->name_bn : $this->name_en;
        $fallback = $locale === 'bn' ? $this->name_en : $this->name_bn;

        return (string) ($primary ?: $fallback);
    }

    /**
     * A unique, URL-safe slug for a new place.
     */
    public static function uniqueSlug(?string $nameEn, ?string $nameBn): string
    {
        $base = Str::slug(Str::limit((string) ($nameEn ?: $nameBn), 150, ''));
        $base = $base === '' ? 'place' : $base;
        $slug = $base;
        $suffix = 2;

        while (self::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * @return BelongsTo<Upazila, $this>
     */
    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class);
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
