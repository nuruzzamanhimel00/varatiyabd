<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Places\PlacePresenter;
use App\Services\Places\PlaceSuggestions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Landmark autocomplete for the map search (`GET /places/suggest?q=`). Open to
 * guests, throttled, and limited to verified, public places.
 */
class PlaceAutocompleteController extends Controller
{
    public function __construct(
        private readonly PlaceSuggestions $suggestions,
        private readonly PlacePresenter $presenter,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $text = $request->query('q');
        $text = is_string($text) ? $text : '';

        return response()->json([
            'data' => $this->suggestions->search($text)
                ->map(fn ($place): array => $this->presenter->suggestion($place))
                ->values()
                ->all(),
        ]);
    }
}
