<?php

namespace App\Services\SavedSearches;

use App\Http\Requests\Public\PropertySearchRequest;
use Illuminate\Support\Arr;

/**
 * Turns arbitrary input into the stored criteria of a saved search.
 *
 * The input is run through the very same request class the public list page
 * uses, so Bangla digits, thousands separators and invalid values are handled
 * identically, unknown keys, `page` and `sort` are dropped, and replaying the
 * result as a query string always gives the same listings as the page itself.
 */
final class CriteriaNormalizer
{
    /** Decimal places kept for a search centre (about 11 m); stops GPS jitter creating duplicates. */
    private const COORDINATE_PRECISION = 4;

    /**
     * @param  array<array-key, mixed>  $input
     * @return array<string, string|int|float>
     */
    public function normalize(array $input): array
    {
        $request = PropertySearchRequest::create('/properties', 'GET', array_filter($input, is_scalar(...)));
        $request->setContainer(app());
        $request->validateResolved();

        $criteria = Arr::except($request->filters()->toQuery(), ['sort']);

        foreach (['lat', 'lng'] as $key) {
            if (isset($criteria[$key])) {
                $criteria[$key] = round((float) $criteria[$key], self::COORDINATE_PRECISION);
            }
        }

        ksort($criteria);

        return $criteria;
    }

    /**
     * Stable fingerprint of a normalised criteria set (key order independent).
     *
     * @param  array<string, string|int|float>  $criteria
     */
    public static function hash(array $criteria): string
    {
        ksort($criteria);

        return sha1((string) json_encode($criteria));
    }
}
