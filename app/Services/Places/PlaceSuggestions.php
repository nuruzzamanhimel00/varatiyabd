<?php

namespace App\Services\Places;

use App\Models\Place;
use Illuminate\Database\Eloquent\Collection;

/**
 * Public autocomplete over verified, public places. Only the place name is
 * matched; `%`, `_` and `!` in the typed text are literal characters.
 */
final class PlaceSuggestions
{
    /**
     * Best matches first: names that start with the text, then shorter names.
     *
     * @return Collection<int, Place>
     */
    public function search(string $text, ?int $limit = null): Collection
    {
        $text = trim($text);
        $limit = max(1, min($limit ?? (int) config('places.autocomplete.limit', 8), 20));

        if (mb_strlen($text) < (int) config('places.autocomplete.min_chars', 2)) {
            return new Collection;
        }

        $text = mb_substr($text, 0, (int) config('places.autocomplete.max_chars', 60));
        $prefix = Place::escapeLike($text).'%';

        return Place::query()
            ->publiclyVisible()
            ->nameContains($text)
            ->with(['area:id,name_bn,name_en', 'upazila:id,name_bn,name_en', 'district:id,name_bn,name_en'])
            ->orderByRaw("case when places.name_en like ? escape '!' or places.name_bn like ? escape '!' then 0 else 1 end", [$prefix, $prefix])
            ->orderBy('places.name_en')
            ->orderBy('places.id')
            ->limit($limit)
            ->get();
    }
}
