<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Places\PlaceImportCommitRequest;
use App\Http\Requests\Places\PlaceImportRequest;
use App\Models\Place;
use App\Models\User;
use App\Services\Places\PlaceCsvImport;
use App\Support\ActivityLogger;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Import authorised place data" (SRS 7.10): upload a CSV, review a dry run
 * with row level errors and duplicates, then confirm. The reviewed rows are
 * kept server side under a one-time token for the admin who uploaded them.
 */
class PlaceImportController extends Controller
{
    public function __construct(private readonly PlaceCsvImport $import) {}

    public function create(): Response
    {
        Gate::authorize('create', Place::class);

        return Inertia::render('admin/places/import', $this->props(null));
    }

    /**
     * The dry run: nothing is saved.
     */
    public function preview(PlaceImportRequest $request): Response
    {
        Gate::authorize('create', Place::class);

        /** @var User $admin */
        $admin = $request->user();
        $file = $request->file('file');

        $result = $this->import->preview((string) $file?->getRealPath());

        $token = Str::random(40);
        Cache::put($this->cacheKey($admin, $token), $result['rows'], now()->addMinutes((int) config('places.import.preview_ttl_minutes', 30)));

        ActivityLogger::log($admin, 'place.import_previewed', null, [
            'rows' => $result['summary']['total'],
            'ready' => $result['summary']['ready'],
            'duplicate' => $result['summary']['duplicate'],
            'invalid' => $result['summary']['invalid'],
        ]);

        return Inertia::render('admin/places/import', $this->props([
            'token' => $token,
            'summary' => $result['summary'],
            'rows' => array_map(fn (array $row): array => [
                'line' => $row['line'],
                'state' => $row['state'],
                'name_bn' => $row['data']['name_bn'] ?? null,
                'name_en' => $row['data']['name_en'] ?? null,
                'category' => $row['data']['category'] ?? null,
                'latitude' => $row['data']['latitude'] ?? null,
                'longitude' => $row['data']['longitude'] ?? null,
                'errors' => $row['errors'],
                'duplicate_of' => $row['duplicate_of'],
            ], $result['rows']),
        ]));
    }

    /**
     * Save the rows of a reviewed dry run.
     */
    public function store(PlaceImportCommitRequest $request): RedirectResponse
    {
        Gate::authorize('create', Place::class);

        /** @var User $admin */
        $admin = $request->user();
        $key = $this->cacheKey($admin, (string) $request->validated('token'));
        $rows = Cache::get($key);

        if (! is_array($rows)) {
            throw ValidationException::withMessages(['token' => __('places.import.errors.expired')]);
        }

        $markVerified = $request->boolean('mark_verified');

        $created = $this->import->commit($rows, $admin, $markVerified, $request->boolean('confirm_licensed'));

        Cache::forget($key);

        ActivityLogger::log($admin, 'place.imported', null, [
            'created' => $created,
            'verified' => $markVerified,
            'skipped' => count($rows) - $created,
        ]);

        return redirect(Locale::route('admin.places.index', ['status' => $markVerified ? 'verified' : 'pending']))
            ->with('success', __('places.flash.imported', ['count' => $created]));
    }

    /**
     * @param  array<string, mixed>|null  $preview
     * @return array<string, mixed>
     */
    private function props(?array $preview): array
    {
        return [
            'preview' => $preview,
            'limits' => [
                'max_rows' => (int) config('places.import.max_rows', 500),
                'max_kb' => (int) config('places.import.max_kb', 512),
            ],
            'columns' => PlaceCsvImport::COLUMNS,
        ];
    }

    private function cacheKey(User $admin, string $token): string
    {
        return "place-import:{$admin->getKey()}:{$token}";
    }
}
