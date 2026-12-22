<?php

namespace App\Http\Controllers\Engagement\Concerns;

use App\Models\Area;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Upazila;
use Illuminate\Support\Facades\Storage;

/**
 * Small, safe property presentation helpers shared by the engagement pages.
 */
trait PresentsProperties
{
    /**
     * Which of the given listings the public may currently see.
     *
     * @param  array<int, int>  $ids
     * @return array<int, int>
     */
    protected function publiclyVisibleIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return Property::query()
            ->publiclyVisible()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    protected function thumbUrl(?string $path): ?string
    {
        return $path === null
            ? null
            : Storage::disk(config('varatiya.uploads.disk'))->url($path);
    }

    /**
     * Bangla or English name for a row that carries `name_bn` / `name_en`.
     */
    protected function localizedName(Area|District|PropertyCategory|Upazila|null $row): ?string
    {
        if ($row === null) {
            return null;
        }

        return app()->getLocale() === 'en' ? $row->name_en : $row->name_bn;
    }
}
