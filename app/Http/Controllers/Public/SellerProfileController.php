<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Public\PropertyCardResource;
use App\Http\Resources\Public\SellerProfileResource;
use App\Http\Resources\Public\SellerSeoResource;
use App\Models\Property;
use App\Services\Reviews\ReviewProfile;
use App\Services\Reviews\Reviews;
use App\Services\SellerProfile;
use App\Support\SellerUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SellerProfileController extends Controller
{
    /**
     * The public seller profile (`GET /sellers/{id}-{slug}`).
     *
     * The id decides which seller it is; a missing or different slug is
     * redirected (301) to the canonical URL. Accounts that are not approved
     * sellers are a plain 404. Never exposes email or phone.
     */
    public function __invoke(Request $request, string $seller, SellerProfile $profiles, Reviews $reviews, ReviewProfile $reviewProfile): Response|RedirectResponse
    {
        $id = SellerUrl::idFrom($seller);

        abort_if($id === null, 404);

        $user = $profiles->findPublic($id);

        abort_if($user === null, 404);

        if (! SellerUrl::isCanonical($seller, $user)) {
            return redirect()->to(SellerUrl::url($user, false).($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
        }

        $listings = $profiles->activeListings($user)
            ->paginate((int) config('varatiya.search.per_page', 12))
            ->withQueryString();

        $activeCount = $listings->total();
        $previousCount = $profiles->previousListings($user)->count();

        $previous = $profiles->previousListings($user)
            ->with(['category:id,name_bn,name_en,slug', 'district:id,name_bn,name_en', 'upazila:id,name_bn,name_en', 'area:id,name_bn,name_en'])
            ->limit(SellerProfile::PREVIOUS_LIMIT)
            ->get();

        $thin = $listings->currentPage() > max(1, $listings->lastPage());

        $reviewsOn = $reviews->enabled();

        return Inertia::render('public/seller', [
            'seller' => SellerProfileResource::make($user)->counts($activeCount, $previousCount)->resolve($request),
            'listings' => PropertyCardResource::paginated($request, $listings),
            'previous' => $previous->map(fn (Property $property): array => SellerProfileResource::previousListing($property))->values()->all(),
            'seo' => SellerSeoResource::make($user, $activeCount, $listings->currentPage(), $thin, $reviewsOn ? $reviewProfile->aggregateRating($user) : null),
            ...($reviewsOn ? ['reviews' => $reviewProfile->props($request, $user, $request->user())] : []),
        ]);
    }
}
