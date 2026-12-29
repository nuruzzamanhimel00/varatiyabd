<?php

namespace App\Http\Controllers\Admin;

use App\Enums\HomeSectionKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\HomeSectionRequest;
use App\Http\Resources\Public\Localized;
use App\Http\Resources\Public\PropertyCardResource;
use App\Models\HomeSection;
use App\Models\Property;
use App\Models\User;
use App\Services\Cms\HomeImages;
use App\Services\Cms\HomePage;
use App\Services\PropertySearch;
use App\Services\ReferenceData;
use App\Services\Search\DiscoveryStats;
use App\Services\Search\PropertyFilters;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * The home page in the admin panel (`/admin/homepage`): order and visibility of the sections, and
 * the text, pictures and settings of each. Saving is live at once; there is no draft.
 * Every route is behind `role:admin`.
 *
 * @phpstan-import-type Section from HomePage
 */
class HomePageController extends Controller
{
    private const LISTING_RESULTS = 10;

    public function __construct(
        private readonly HomePage $page,
        private readonly HomeImages $images,
    ) {}

    public function index(): Response
    {
        return Inertia::render('admin/homepage/index', [
            'sections' => array_map($this->summary(...), $this->page->sections()),
        ]);
    }

    /**
     * Save the order (the order of the list) and which sections show. The hero stays first and visible.
     */
    public function layout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sections' => ['required', 'array', 'list'],
            'sections.*.key' => ['required', 'distinct', Rule::enum(HomeSectionKey::class)],
            'sections.*.visible' => ['required', 'boolean'],
        ]);

        if (count($data['sections']) !== count(HomeSectionKey::cases())) {
            throw ValidationException::withMessages(['sections' => [__('home.validation.layout')]]);
        }

        /** @var User $admin */
        $admin = $request->user();

        DB::transaction(function () use ($data, $admin): void {
            foreach ($data['sections'] as $position => $section) {
                HomeSection::query()->updateOrCreate(['key' => $section['key']], [
                    'sort_order' => $position,
                    'is_visible' => $section['key'] === HomeSectionKey::Hero->value || (bool) $section['visible'],
                    'updated_by' => $admin->id,
                ]);
            }
        });

        HomePage::forget();
        ActivityLogger::log($admin, 'home_section.layout_updated');

        return back()->with('success', __('home.flash.layout_saved'));
    }

    public function edit(HomeSectionKey $section, ReferenceData $reference, DiscoveryStats $stats): Response
    {
        $current = $this->page->find($section);
        $pictures = [];

        foreach (HomePage::imageNames($current['settings']) as $name) {
            $pictures[$name] = $this->images->urls($name)['src'] ?? null;
        }

        return Inertia::render('admin/homepage/edit', [
            'section' => [
                ...$this->summary($current),
                'content' => $current['content'],
                'settings' => [...$current['settings'], 'images' => (object) $current['settings']['images']],
                'item_range' => $section->itemRange(),
                'limit_range' => $section->limitRange(),
            ],
            'pictures' => (object) $pictures,
            'categories' => $section !== HomeSectionKey::Categories ? [] : array_map(fn (array $category): array => [
                'slug' => $category['slug'],
                'name' => Localized::pick($category['name_bn'], $category['name_en']) ?? $category['slug'],
            ], $reference->categories()),
            'listings' => $this->pickedListings($current['settings']['property_ids']),
            'icons' => HomePage::icons($section),
            'places' => HomePage::PLACES,
            'budgets' => HomePage::BUDGETS,
            'min_ceiling' => HomePage::MIN_CEILING,
            'interval_range' => HomePage::INTERVAL,
            'minimum_range' => HomePage::MINIMUM,
            'totals' => $section === HomeSectionKey::Stats ? $stats->communityCounts() : (object) [],
            'max_slides' => HomePage::MAX_SLIDES,
        ]);
    }

    public function update(HomeSectionRequest $request, HomeSectionKey $section): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $before = HomePage::imageNames($this->page->find($section)['settings']);
        $stored = [];

        try {
            $settings = $request->settings(function (UploadedFile $file, int $height, string $field) use (&$stored): string {
                return $stored[] = $this->images->store($file, $height, $field);
            });

            $row = $this->row($section);
            $row->fill(['content' => $request->content(), 'settings' => $settings, 'updated_by' => $admin->id])->save();
        } catch (Throwable $exception) {
            array_map($this->images->delete(...), $stored);

            throw $exception;
        }

        $this->deleteUnused($section, $before);
        ActivityLogger::log($admin, 'home_section.updated', $row, ['section' => $section->value]);

        return back()->with('success', __('home.flash.saved'));
    }

    /**
     * Back to the built-in text and pictures; the place on the page and its visibility stay.
     */
    public function reset(Request $request, HomeSectionKey $section): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $before = HomePage::imageNames($this->page->find($section)['settings']);

        $row = $this->row($section);
        $row->fill(['content' => null, 'settings' => null, 'updated_by' => $admin->id])->save();

        $this->deleteUnused($section, $before);
        ActivityLogger::log($admin, 'home_section.reset', $row, ['section' => $section->value]);

        return back()->with('success', __('home.flash.reset'));
    }

    /**
     * Public listings to pick from (`GET /admin/homepage/listings?q=`, JSON).
     */
    public function listings(Request $request, PropertySearch $search): JsonResponse
    {
        $text = $request->query('q');
        $text = is_string($text) ? mb_substr(trim($text), 0, 100) : '';

        $listings = $search->listingQuery(new PropertyFilters(q: $text === '' ? null : $text))->limit(self::LISTING_RESULTS)->get();

        return response()->json(['data' => $listings->map(fn (Property $property): array => $this->listing($property, true))->all()]);
    }

    /**
     * The saved row, or a new one that keeps the section where it is.
     */
    private function row(HomeSectionKey $section): HomeSection
    {
        return HomeSection::query()->firstOrNew(['key' => $section->value], [
            'sort_order' => array_search($section, HomeSectionKey::cases(), true) ?: 0,
            'is_visible' => true,
        ]);
    }

    /**
     * @param  list<string>  $before
     */
    private function deleteUnused(HomeSectionKey $section, array $before): void
    {
        $now = HomePage::imageNames($this->page->find($section)['settings']);

        array_map($this->images->delete(...), array_diff($before, $now));
    }

    /**
     * @param  Section  $section
     * @return array{key: string, name: string, title: string, visible: bool, customised: bool}
     */
    private function summary(array $section): array
    {
        return [
            'key' => $section['key']->value,
            'name' => __('home.names.'.$section['key']->value),
            'title' => $section['content']['title'][app()->getLocale() === 'en' ? 'en' : 'bn'],
            'visible' => $section['visible'],
            'customised' => $section['customised'],
        ];
    }

    /**
     * The hand-picked listings in order, with whether the public can still see each one.
     *
     * @param  list<int>  $ids
     * @return list<array{id: int, title: string, location: string, cover_url: string|null, public: bool}>
     */
    private function pickedListings(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $listings = Property::query()->with(['district', 'upazila', 'area', 'coverImage'])->whereKey($ids)->get()->keyBy('id');
        $public = Property::query()->publiclyVisible()->whereKey($ids)->pluck('id')->all();
        $picked = [];

        foreach ($ids as $id) {
            $listing = $listings->get($id);

            if ($listing !== null) {
                $picked[] = $this->listing($listing, in_array($id, $public, true));
            }
        }

        return $picked;
    }

    /**
     * @return array{id: int, title: string, location: string, cover_url: string|null, public: bool}
     */
    private function listing(Property $property, bool $public): array
    {
        return [
            'id' => $property->id,
            'title' => $property->title,
            'location' => PropertyCardResource::locationLabel($property),
            'cover_url' => Localized::fileUrl($property->coverImage?->thumb_path),
            'public' => $public,
        ];
    }
}
