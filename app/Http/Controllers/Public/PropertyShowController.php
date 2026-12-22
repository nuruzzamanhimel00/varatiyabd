<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Public\PropertyCardResource;
use App\Http\Resources\Public\PropertyDetailResource;
use App\Http\Resources\Public\PropertySeoResource;
use App\Services\PropertySearch;
use App\Services\PropertyViewRecorder;
use App\Support\PropertyUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PropertyShowController extends Controller
{
    /**
     * The public details page of a listing (`GET /properties/{id}-{slug}`).
     *
     * The id decides which listing it is; a missing or different slug is
     * redirected (301) to the canonical URL. Listings the public may not see
     * are a plain 404; rented listings stay up with a banner and `noindex`.
     */
    public function __invoke(Request $request, string $property, PropertySearch $search, PropertyViewRecorder $views): Response|RedirectResponse
    {
        $id = PropertyUrl::idFrom($property);

        abort_if($id === null, 404);

        $listing = $search->findForShow($id);

        abort_if($listing === null, 404);

        if (! PropertyUrl::isCanonical($property, $listing)) {
            return redirect()->to(PropertyUrl::url($listing, false).($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
        }

        if ($listing->status->isPubliclyVisible()) {
            $views->record($request, $listing);
        }

        return Inertia::render('public/properties/show', [
            'property' => PropertyDetailResource::make($listing)->resolve($request),
            'nearby' => PropertyCardResource::collection($search->nearby($listing))->resolve($request),
            'seo' => PropertySeoResource::make($listing),
        ]);
    }
}
