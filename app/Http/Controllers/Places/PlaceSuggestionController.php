<?php

namespace App\Http\Controllers\Places;

use App\Enums\PlaceCategory;
use App\Enums\PlaceSource;
use App\Enums\PlaceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Places\SuggestPlaceRequest;
use App\Http\Requests\Property\PropertyFormRequest;
use App\Models\Place;
use App\Models\User;
use App\Notifications\PlaceSuggested;
use App\Services\Places\PlacePresenter;
use App\Services\Support\SupportTicketService;
use App\Support\ActivityLogger;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A member's own place suggestions (`/my-places`): suggest a missing landmark,
 * follow its review status, withdraw one that is still pending. Only the
 * member's own rows are ever listed.
 */
class PlaceSuggestionController extends Controller
{
    private const PER_PAGE = 15;

    public function __construct(private readonly PlacePresenter $presenter) {}

    public function index(Request $request): Response
    {
        Gate::authorize('suggest', Place::class);

        /** @var User $user */
        $user = $request->user();

        $paginator = Place::query()
            ->where('submitted_by', $user->getKey())
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->through(function (Place $place): array {
            $row = $this->presenter->row($place);

            // The review team's names stay private.
            unset($row['submitted_by'], $row['verified_by']);

            return $row;
        });

        return Inertia::render('dashboard/places/index', [
            'places' => $paginator,
            'pending_count' => Place::query()->where('submitted_by', $user->getKey())->where('status', PlaceStatus::Pending->value)->count(),
            'max_pending' => (int) config('places.suggest.max_pending', 10),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('suggest', Place::class);

        return Inertia::render('dashboard/places/create', [
            'categories' => PlaceCategory::values(),
            'bounds' => [
                'lat' => [PropertyFormRequest::LAT_MIN, PropertyFormRequest::LAT_MAX],
                'lng' => [PropertyFormRequest::LNG_MIN, PropertyFormRequest::LNG_MAX],
            ],
            'note_max' => (int) config('places.suggest.note_max', 500),
        ]);
    }

    public function store(SuggestPlaceRequest $request): RedirectResponse
    {
        Gate::authorize('suggest', Place::class);

        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $place = Place::query()->create([
            'name_bn' => $data['name_bn'] ?? null,
            'name_en' => $data['name_en'] ?? null,
            'slug' => Place::uniqueSlug($data['name_en'] ?? null, $data['name_bn'] ?? null),
            'category' => $data['category'],
            'address' => $data['address'] ?? null,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'submitter_note' => $data['note'] ?? null,
            'source' => PlaceSource::UserSubmitted,
            'status' => PlaceStatus::Pending,
            'is_public' => true,
            'submitted_by' => $user->getKey(),
        ]);

        ActivityLogger::log($user, 'place.suggested', $place, [
            'name_en' => $place->name_en,
            'category' => $place->category->value,
        ]);

        Notification::send(
            SupportTicketService::activeAdmins(),
            new PlaceSuggested($place->getKey(), $place->displayName(Locale::default())),
        );

        return redirect(Locale::route('places.mine.index'))->with('success', __('places.flash.suggested'));
    }

    public function destroy(Request $request, Place $place): RedirectResponse
    {
        Gate::authorize('withdraw', $place);

        /** @var User $user */
        $user = $request->user();

        $place->delete();

        ActivityLogger::log($user, 'place.withdrawn', null, ['place_id' => $place->getKey(), 'name_en' => $place->name_en]);

        return back()->with('success', __('places.flash.withdrawn'));
    }
}
