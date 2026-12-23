<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlaceCategory;
use App\Enums\PlaceSource;
use App\Enums\PlaceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Places\PlaceRequest;
use App\Http\Requests\Places\RejectPlaceRequest;
use App\Http\Requests\Property\PropertyFormRequest;
use App\Models\Place;
use App\Models\User;
use App\Services\Places\PlaceDuplicates;
use App\Services\Places\PlacePresenter;
use App\Services\Places\PlaceWorkflow;
use App\Support\ActivityLogger;
use App\Support\Locale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin management of the place database (`/admin/places`, SRS 7.10): list and
 * approval queue, add / edit with a map picker, duplicate search, verify,
 * reject, archive / restore and the public visibility switch. Every change is
 * written to the audit log.
 */
class PlaceController extends Controller
{
    private const PER_PAGE = 20;

    public function __construct(
        private readonly PlaceWorkflow $workflow,
        private readonly PlaceDuplicates $duplicates,
        private readonly PlacePresenter $presenter,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Place::class);

        $validated = $request->validate([
            'status' => ['nullable', 'in:all,'.implode(',', array_column(PlaceStatus::cases(), 'value'))],
            'category' => ['nullable', 'in:'.implode(',', PlaceCategory::values())],
            'source' => ['nullable', 'in:'.implode(',', array_column(PlaceSource::cases(), 'value'))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $status = $validated['status'] ?? 'all';
        $search = trim((string) ($validated['q'] ?? ''));

        $paginator = Place::query()
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when(isset($validated['category']), fn ($query) => $query->where('category', $validated['category']))
            ->when(isset($validated['source']), fn ($query) => $query->where('source', $validated['source']))
            ->when($search !== '', fn ($query) => $query->nameContains($search))
            ->with(['area:id,name_bn,name_en', 'upazila:id,name_bn,name_en', 'district:id,name_bn,name_en', 'submitter:id,name', 'verifier:id,name'])
            ->when(
                $status === PlaceStatus::Pending->value,
                fn ($query) => $query->orderBy('created_at')->orderBy('id'),
                fn ($query) => $query->latest('updated_at')->latest('id'),
            )
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->through(function (Place $place): array {
            $row = $this->presenter->row($place);

            // The approval queue flags likely duplicates up front.
            $row['duplicate_count'] = $place->status === PlaceStatus::Pending ? count($this->workflow->duplicatesOf($place)) : 0;

            return $row;
        });

        $counts = Place::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('admin/places/index', [
            'places' => $paginator,
            'filters' => ['status' => $status, 'category' => $validated['category'] ?? '', 'source' => $validated['source'] ?? '', 'q' => $search],
            'counts' => [
                'all' => (int) $counts->sum(),
                ...collect(PlaceStatus::cases())->mapWithKeys(fn (PlaceStatus $case): array => [$case->value => (int) ($counts[$case->value] ?? 0)])->all(),
            ],
            'statuses' => array_column(PlaceStatus::cases(), 'value'),
            'categories' => PlaceCategory::values(),
            'sources' => array_column(PlaceSource::cases(), 'value'),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Place::class);

        return Inertia::render('admin/places/form', $this->formProps(null));
    }

    public function store(PlaceRequest $request): RedirectResponse
    {
        Gate::authorize('create', Place::class);

        /** @var User $admin */
        $admin = $request->user();
        $data = $request->validated();

        $duplicates = $this->duplicates->find(
            $data['name_bn'] ?? null,
            $data['name_en'] ?? null,
            (float) $data['latitude'],
            (float) $data['longitude'],
            isset($data['area_id']) ? (int) $data['area_id'] : null,
        );

        if ($duplicates !== [] && ! $request->boolean('confirm_duplicate')) {
            return back()->withInput()->withErrors(['confirm_duplicate' => __('places.errors.confirm_duplicate')]);
        }

        $place = Place::query()->create([
            ...$this->attributes($data),
            'slug' => Place::uniqueSlug($data['name_en'] ?? null, $data['name_bn'] ?? null),
            'source' => $data['source'],
            'status' => PlaceStatus::Verified,
            'verified_by' => $admin->getKey(),
            'verified_at' => now(),
        ]);

        ActivityLogger::log($admin, 'place.created', $place, [
            'name_en' => $place->name_en,
            'category' => $place->category->value,
            'source' => $place->source->value,
            'duplicate_confirmed' => $duplicates !== [],
        ]);

        return redirect(Locale::route('admin.places.edit', ['place' => $place->getKey()]))->with('success', __('places.flash.created'));
    }

    public function edit(Place $place): Response
    {
        Gate::authorize('update', $place);

        return Inertia::render('admin/places/form', $this->formProps($place));
    }

    public function update(PlaceRequest $request, Place $place): RedirectResponse
    {
        Gate::authorize('update', $place);

        /** @var User $admin */
        $admin = $request->user();
        $data = $request->validated();

        $place->fill([
            ...$this->attributes($data),
            'name_bn' => $data['name_bn'] ?? null,
            'name_en' => $data['name_en'] ?? null,
        ])->save();

        ActivityLogger::log($admin, 'place.updated', $place, [
            'name_en' => $place->name_en,
            'category' => $place->category->value,
            'changed' => array_keys($place->getChanges()),
        ]);

        return back()->with('success', __('places.flash.updated'));
    }

    public function verify(Request $request, Place $place): RedirectResponse
    {
        Gate::authorize('update', $place);

        /** @var User $admin */
        $admin = $request->user();
        $request->validate(['confirm_duplicate' => ['sometimes', 'boolean']]);

        $confirmed = $request->boolean('confirm_duplicate');
        $flagged = $this->workflow->duplicatesOf($place) !== [];

        $this->workflow->verify($place, $admin, $confirmed);

        ActivityLogger::log($admin, 'place.verified', $place, [
            'name_en' => $place->name_en,
            'duplicate_confirmed' => $flagged && $confirmed,
        ]);

        return back()->with('success', __('places.flash.verified'));
    }

    public function reject(RejectPlaceRequest $request, Place $place): RedirectResponse
    {
        Gate::authorize('update', $place);

        /** @var User $admin */
        $admin = $request->user();
        $reason = (string) $request->validated('reason');

        $this->workflow->reject($place, $admin, $reason);

        ActivityLogger::log($admin, 'place.rejected', $place, ['name_en' => $place->name_en, 'reason' => $reason]);

        return back()->with('success', __('places.flash.rejected'));
    }

    public function archive(Request $request, Place $place): RedirectResponse
    {
        Gate::authorize('update', $place);

        /** @var User $admin */
        $admin = $request->user();

        $this->workflow->archive($place);

        ActivityLogger::log($admin, 'place.archived', $place, ['name_en' => $place->name_en]);

        return back()->with('success', __('places.flash.archived'));
    }

    public function restore(Request $request, Place $place): RedirectResponse
    {
        Gate::authorize('update', $place);

        /** @var User $admin */
        $admin = $request->user();

        $this->workflow->restore($place);

        ActivityLogger::log($admin, 'place.restored', $place, ['name_en' => $place->name_en, 'status' => $place->status->value]);

        return back()->with('success', __('places.flash.restored'));
    }

    public function visibility(Request $request, Place $place): RedirectResponse
    {
        Gate::authorize('update', $place);

        /** @var User $admin */
        $admin = $request->user();
        $public = (bool) $request->validate(['is_public' => ['required', 'boolean']])['is_public'];

        $this->workflow->setVisibility($place, $public);

        ActivityLogger::log($admin, 'place.visibility_changed', $place, ['name_en' => $place->name_en, 'is_public' => $public]);

        return back()->with('success', __($public ? 'places.flash.shown' : 'places.flash.hidden'));
    }

    /**
     * Possible duplicates of what the admin is typing (JSON, for the form).
     */
    public function duplicateSearch(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Place::class);

        $validated = $request->validate([
            'name_bn' => ['nullable', 'string', 'max:190'],
            'name_en' => ['nullable', 'string', 'max:190'],
            'latitude' => ['required', 'numeric', 'between:'.PropertyFormRequest::LAT_MIN.','.PropertyFormRequest::LAT_MAX],
            'longitude' => ['required', 'numeric', 'between:'.PropertyFormRequest::LNG_MIN.','.PropertyFormRequest::LNG_MAX],
            'area_id' => ['nullable', 'integer'],
            'ignore' => ['nullable', 'integer'],
        ]);

        $found = $this->duplicates->find(
            $validated['name_bn'] ?? null,
            $validated['name_en'] ?? null,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            isset($validated['area_id']) ? (int) $validated['area_id'] : null,
            isset($validated['ignore']) ? (int) $validated['ignore'] : null,
        );

        return response()->json(['data' => array_map($this->presenter->duplicate(...), $found)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formProps(?Place $place): array
    {
        return [
            'place' => $place === null ? null : $this->presenter->form($place),
            'duplicates' => $place === null ? [] : array_map($this->presenter->duplicate(...), $this->workflow->duplicatesOf($place)),
            'categories' => PlaceCategory::values(),
            'sources' => [PlaceSource::Manual->value, PlaceSource::Osm->value, PlaceSource::Import->value],
            'bounds' => [
                'lat' => [PropertyFormRequest::LAT_MIN, PropertyFormRequest::LAT_MAX],
                'lng' => [PropertyFormRequest::LNG_MIN, PropertyFormRequest::LNG_MAX],
            ],
        ];
    }

    /**
     * The columns an admin form may set.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'name_bn' => $data['name_bn'] ?? null,
            'name_en' => $data['name_en'] ?? null,
            'category' => $data['category'],
            'address' => $data['address'] ?? null,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'district_id' => $data['district_id'] ?? null,
            'upazila_id' => $data['upazila_id'] ?? null,
            'area_id' => $data['area_id'] ?? null,
            'source_note' => $data['source_note'] ?? null,
            'is_public' => (bool) ($data['is_public'] ?? true),
        ];
    }
}
