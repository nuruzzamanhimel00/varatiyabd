<?php

namespace App\Http\Controllers\Engagement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Engagement\Concerns\PresentsProperties;
use App\Models\Area;
use App\Models\District;
use App\Models\Favourite;
use App\Models\Property;
use App\Models\Upazila;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FavouriteController extends Controller
{
    use PresentsProperties;

    private const PER_PAGE = 12;

    /**
     * Saved listings. A listing that is no longer public is returned as an
     * "unavailable" tile with its id only, never its details.
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $paginator = Favourite::query()
            ->where('user_id', $user->getKey())
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $ids = $paginator->getCollection()->pluck('property_id')->map(fn (mixed $id): int => (int) $id)->all();

        $visible = $ids === [] ? collect() : Property::query()
            ->publiclyVisible()
            ->whereIn('id', $ids)
            ->with(['coverImage', 'category', 'area', 'upazila', 'district', 'owner'])
            ->get()
            ->keyBy('id');

        $paginator->through(function (Favourite $favourite) use ($visible): array {
            $property = $visible->get($favourite->property_id);

            return [
                'id' => $favourite->getKey(),
                'property_id' => $favourite->property_id,
                'saved_at' => $favourite->created_at?->toIso8601String(),
                'available' => $property !== null,
                'property' => $property === null ? null : $this->card($property),
            ];
        });

        return Inertia::render('dashboard/favourites/index', [
            'favourites' => $paginator,
        ]);
    }

    /**
     * Toggle (or, with `favourited`, set) the favourite state. Only public
     * listings can be newly saved; removing is always allowed, even for
     * listings that were hidden or deleted since.
     */
    public function toggle(Request $request, Property $property): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate(['favourited' => ['sometimes', 'boolean']]);

        $existing = Favourite::query()
            ->where('user_id', $user->getKey())
            ->where('property_id', $property->getKey())
            ->first();

        $desired = array_key_exists('favourited', $validated)
            ? (bool) $validated['favourited']
            : $existing === null;

        if ($desired && $existing === null) {
            $visible = Property::query()->publiclyVisible()->whereKey($property->getKey())->exists();

            abort_unless($visible, 404, __('engagement.favourite.unavailable'));

            try {
                Favourite::query()->create([
                    'user_id' => $user->getKey(),
                    'property_id' => $property->getKey(),
                ]);
            } catch (UniqueConstraintViolationException) {
                // A concurrent request saved it first: already in the desired state.
            }
        }

        if (! $desired && $existing !== null) {
            $existing->delete();
        }

        if ($request->expectsJson()) {
            return response()->json(['favourited' => $desired]);
        }

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Property $property): array
    {
        $location = collect([$property->area, $property->upazila, $property->district])
            ->map(fn (Area|District|Upazila|null $row): ?string => $this->localizedName($row))
            ->filter()
            ->unique()
            ->implode(', ');

        return [
            'id' => $property->getKey(),
            'slug' => $property->slug,
            'title' => $property->title,
            'cover_url' => $this->thumbUrl($property->coverImage?->thumb_path),
            'monthly_rent' => $property->monthly_rent,
            'category_name' => $this->localizedName($property->category) ?? '',
            'location_label' => $location,
            'bedrooms' => $property->bedrooms,
            'bathrooms' => $property->bathrooms,
            'size_sqft' => $property->size_sqft,
            'is_verified_owner' => $property->owner->isAdminVerified(),
        ];
    }
}
