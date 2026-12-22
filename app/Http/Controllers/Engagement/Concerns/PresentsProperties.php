<?php

namespace App\Http\Controllers\Engagement\Concerns;

use App\Http\Resources\Public\PropertyCardResource;
use App\Models\Property;

/**
 * Visibility helper shared by the engagement pages. Card data lives in
 * {@see PropertyCardResource}.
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
}
