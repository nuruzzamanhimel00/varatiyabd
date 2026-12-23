<?php

namespace App\Http\Controllers\SavedSearches;

use App\Http\Controllers\Controller;
use App\Http\Requests\SavedSearches\StoreSavedSearchRequest;
use App\Http\Requests\SavedSearches\ToggleSavedSearchNotificationsRequest;
use App\Http\Requests\SavedSearches\UpdateSavedSearchRequest;
use App\Models\SavedSearch;
use App\Models\User;
use App\Services\SavedSearches\CriteriaNormalizer;
use App\Services\SavedSearches\SavedSearchSummary;
use App\Services\Search\PropertyFilters;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SavedSearchController extends Controller
{
    public function __construct(private readonly SavedSearchSummary $summary) {}

    /**
     * The signed-in user's saved searches (never anyone else's).
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $searches = SavedSearch::query()
            ->where('user_id', $user->getKey())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(SavedSearch::MAX_PER_USER)
            ->get();

        $selected = $this->summary->selectedFor($searches);

        return Inertia::render('dashboard/saved-searches/index', [
            'savedSearches' => $searches->map(fn (SavedSearch $search): array => [
                'id' => $search->getKey(),
                'name' => $search->name,
                'source' => $search->source,
                'notify' => $search->notify,
                'filters' => PropertyFilters::fromArray($search->criteria)->toArray(),
                'selected' => $selected[$search->getKey()],
                'open_url' => $search->path(),
                'last_notified_at' => $search->last_notified_at?->toIso8601String(),
                'created_at' => $search->created_at?->toIso8601String(),
            ])->values()->all(),
            'limit' => SavedSearch::MAX_PER_USER,
        ]);
    }

    /**
     * Save the current filters. The same criteria saved twice return the
     * existing record (`status: duplicate`); the 21st search is refused.
     */
    public function store(StoreSavedSearchRequest $request, CriteriaNormalizer $normalizer): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', SavedSearch::class);

        $criteria = $normalizer->normalize($request->rawCriteria());

        if ($criteria === []) {
            throw ValidationException::withMessages(['criteria' => __('saved_searches.validation.empty')]);
        }

        $hash = CriteriaNormalizer::hash($criteria);
        $existing = $this->findDuplicate($user, $hash);

        if ($existing !== null) {
            return $this->stored($request, $existing, created: false);
        }

        $name = $request->customName() ?? $this->summary->defaultName($criteria);

        try {
            $search = DB::transaction(function () use ($user, $criteria, $hash, $name, $request): SavedSearch {
                // Serialise concurrent saves of one account so the limit cannot be raced.
                User::query()->whereKey($user->getKey())->lockForUpdate()->first();

                if (SavedSearch::query()->where('user_id', $user->getKey())->count() >= SavedSearch::MAX_PER_USER) {
                    throw ValidationException::withMessages([
                        'limit' => __('saved_searches.validation.limit', ['max' => SavedSearch::MAX_PER_USER]),
                    ]);
                }

                return SavedSearch::query()->create([
                    'user_id' => $user->getKey(),
                    'name' => $name,
                    'source' => $request->source(),
                    'criteria' => $criteria,
                    'criteria_hash' => $hash,
                    'notify' => true,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $existing = $this->findDuplicate($user, $hash);

            if ($existing === null) {
                throw ValidationException::withMessages(['criteria' => __('saved_searches.duplicate')]);
            }

            return $this->stored($request, $existing, created: false);
        }

        return $this->stored($request, $search, created: true);
    }

    public function update(UpdateSavedSearchRequest $request, SavedSearch $savedSearch): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $savedSearch);

        $savedSearch->forceFill(['name' => $request->name()])->save();

        return $this->respond($request, $savedSearch, __('saved_searches.updated'));
    }

    /**
     * Turn alerts on or off. Turning them on starts counting from now, so an
     * old pause never produces a flood of "new" listings.
     */
    public function notifications(ToggleSavedSearchNotificationsRequest $request, SavedSearch $savedSearch): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $savedSearch);

        $notify = $request->notify();

        $savedSearch->forceFill([
            'notify' => $notify,
            'last_checked_at' => $notify && ! $savedSearch->notify ? now() : $savedSearch->last_checked_at,
        ])->save();

        return $this->respond($request, $savedSearch, __($notify ? 'saved_searches.notify_on' : 'saved_searches.notify_off'));
    }

    public function destroy(Request $request, SavedSearch $savedSearch): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $savedSearch);

        $savedSearch->delete();

        return $request->expectsJson()
            ? response()->json(['deleted' => true])
            : back()->with('success', __('saved_searches.deleted'));
    }

    private function findDuplicate(User $user, string $hash): ?SavedSearch
    {
        return SavedSearch::query()
            ->where('user_id', $user->getKey())
            ->where('criteria_hash', $hash)
            ->first();
    }

    private function stored(Request $request, SavedSearch $search, bool $created): JsonResponse|RedirectResponse
    {
        $message = __($created ? 'saved_searches.saved' : 'saved_searches.duplicate');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $created ? 'created' : 'duplicate',
                'message' => $message,
                'saved_search' => $this->present($search),
            ], $created ? 201 : 200);
        }

        return back()->with($created ? 'success' : 'info', $message);
    }

    private function respond(Request $request, SavedSearch $search, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message, 'saved_search' => $this->present($search)])
            : back()->with('success', $message);
    }

    /**
     * @return array{id: int, name: string, notify: bool}
     */
    private function present(SavedSearch $search): array
    {
        return ['id' => $search->getKey(), 'name' => $search->name, 'notify' => $search->notify];
    }
}
