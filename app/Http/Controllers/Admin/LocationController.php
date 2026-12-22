<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CatalogSupport;
use App\Http\Requests\Catalog\LocationLevel;
use App\Http\Requests\Catalog\LocationRequest;
use App\Http\Requests\Catalog\MoveRequest;
use App\Http\Requests\Catalog\ToggleActiveRequest;
use App\Models\City;
use App\Models\District;
use App\Models\Upazila;
use App\Services\ReferenceData;
use App\Support\ActivityLogger;
use App\Support\Locale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin management of the location tree (`/admin/locations`).
 *
 * One controller serves every level (division, district, city, upazila,
 * area): the list is drilled down with `?level=&parent=`, and writes address
 * a row as `/admin/locations/{level}/{id}`.
 */
class LocationController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request): Response|RedirectResponse
    {
        $level = LocationLevel::tryFrom($request->string('level')->toString()) ?? LocationLevel::Division;
        $parentLevel = $level->parentLevel();
        $parent = null;

        if ($parentLevel !== null) {
            $parent = $parentLevel->modelClass()::query()->find($request->integer('parent'));

            if ($parent === null) {
                return redirect(Locale::route('admin.locations.index'));
            }
        }

        $query = $level->modelClass()::query()->withCount($this->countRelations($level));

        if ($parent !== null && $level->parentColumn() !== null) {
            $query->where($level->parentColumn(), $parent->getKey());
        }

        $items = $query
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Model $row): array => $this->present($level, $row));

        return Inertia::render('admin/locations/index', [
            'level' => $level->value,
            'parent' => $this->parentPayload($parentLevel, $parent),
            'breadcrumb' => $this->breadcrumb($parentLevel, $parent),
            'tabs' => $this->tabs($parentLevel),
            'cities' => $this->cityOptions($level, $parent),
            'items' => $items,
        ]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        $level = $request->level();
        $data = $request->validated();
        $parentId = $request->parentId();

        $siblings = $this->siblings($level, $parentId);

        $row = $level->modelClass()::query()->create([
            ...($level->parentColumn() !== null ? [$level->parentColumn() => $parentId] : []),
            ...Arr::only($data, ['name_bn', 'name_en', 'latitude', 'longitude', 'city_id']),
            'slug' => $data['slug'] ?? CatalogSupport::uniqueSlug($siblings, $data['name_en']),
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => CatalogSupport::nextSortOrder($siblings),
        ]);

        $this->recordChange($request, 'location.created', $level, $row);

        return $this->backToList($level, $row)->with('success', __('catalog.flash.location_created'));
    }

    public function update(LocationRequest $request, string $level, int $id): RedirectResponse
    {
        $levelEnum = $request->level();
        $row = $request->existing();
        $data = $request->validated();

        $row->fill(Arr::only($data, ['name_bn', 'name_en', 'latitude', 'longitude', 'city_id']));

        if (isset($data['slug'])) {
            $row->setAttribute('slug', $data['slug']);
        }

        $row->save();

        $this->recordChange($request, 'location.updated', $levelEnum, $row);

        return $this->backToList($levelEnum, $row)->with('success', __('catalog.flash.location_updated'));
    }

    public function destroy(Request $request, string $level, int $id): RedirectResponse
    {
        $levelEnum = $this->resolveLevel($level);
        $row = $this->find($levelEnum, $id);

        $reasons = $this->blockers($levelEnum, $row);

        if ($reasons !== []) {
            return back()->with('error', __('catalog.flash.location_in_use', ['reasons' => implode(', ', $reasons)]));
        }

        $this->recordChange($request, 'location.deleted', $levelEnum, $row);
        $row->delete();

        return $this->backToList($levelEnum, $row)->with('success', __('catalog.flash.location_deleted'));
    }

    public function toggle(ToggleActiveRequest $request, string $level, int $id): RedirectResponse
    {
        $levelEnum = $this->resolveLevel($level);
        $row = $this->find($levelEnum, $id);

        $row->setAttribute('is_active', $request->boolean('is_active'));
        $row->save();

        $this->recordChange($request, $row->getAttribute('is_active') ? 'location.activated' : 'location.deactivated', $levelEnum, $row);

        return back()->with('success', __($row->getAttribute('is_active') ? 'catalog.flash.location_activated' : 'catalog.flash.location_deactivated'));
    }

    public function move(MoveRequest $request, string $level, int $id): RedirectResponse
    {
        $levelEnum = $this->resolveLevel($level);
        $row = $this->find($levelEnum, $id);
        $column = $levelEnum->parentColumn();

        $siblings = $this->siblings($levelEnum, $column === null ? null : (int) $row->getAttribute($column));

        if (CatalogSupport::move($siblings, $row, $request->string('direction')->toString())) {
            $this->recordChange($request, 'location.reordered', $levelEnum, $row, ['direction' => $request->string('direction')->toString()]);
        }

        return back();
    }

    private function resolveLevel(string $level): LocationLevel
    {
        return LocationLevel::tryFrom($level) ?? abort(404);
    }

    private function find(LocationLevel $level, int $id): Model
    {
        return $level->modelClass()::query()->find($id) ?? abort(404);
    }

    /**
     * @return Builder<Model>
     */
    private function siblings(LocationLevel $level, ?int $parentId): Builder
    {
        $query = $level->modelClass()::query();

        if ($level->parentColumn() !== null) {
            $query->where($level->parentColumn(), $parentId);
        }

        return $query;
    }

    /**
     * Relations to count for a list row; listings count even when soft deleted
     * because their foreign keys still point at the location.
     *
     * @return array<int|string, mixed>
     */
    private function countRelations(LocationLevel $level): array
    {
        $relations = [];

        foreach ($level->blockingRelations() as $relation) {
            if ($relation === 'properties') {
                $relations['properties'] = fn ($query) => $query->withTrashed();

                continue;
            }

            $relations[] = $relation;
        }

        return $relations;
    }

    /**
     * Reasons the row cannot be deleted (anything still pointing at it).
     *
     * @return list<string>
     */
    private function blockers(LocationLevel $level, Model $row): array
    {
        $reasons = [];

        foreach ($level->blockingRelations() as $relation) {
            $relationQuery = $row->{$relation}();

            if ($relation === 'properties') {
                $relationQuery = $relationQuery->withTrashed();
            }

            if ($relationQuery->exists()) {
                $reasons[] = __("catalog.blockers.{$relation}");
            }
        }

        return $reasons;
    }

    /**
     * Redirect to the list the row belongs to, keeping the drill-down state.
     */
    private function backToList(LocationLevel $level, Model $row): RedirectResponse
    {
        $column = $level->parentColumn();

        $parameters = $column === null
            ? []
            : ['level' => $level->value, 'parent' => $row->getAttribute($column)];

        return redirect(Locale::route('admin.locations.index', $parameters));
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function recordChange(Request $request, string $action, LocationLevel $level, Model $row, array $extra = []): void
    {
        ActivityLogger::log($request->user(), $action, null, [
            'level' => $level->value,
            'location_id' => $row->getKey(),
            'slug' => $row->getAttribute('slug'),
            'name_en' => $row->getAttribute('name_en'),
            ...$extra,
        ]);

        app(ReferenceData::class)->forget();
    }

    /**
     * The row whose children are listed, with its level.
     *
     * @return array{level: string, id: int, slug: string, name_bn: string, name_en: string}|null
     */
    private function parentPayload(?LocationLevel $parentLevel, ?Model $parent): ?array
    {
        if ($parentLevel === null || $parent === null) {
            return null;
        }

        return ['level' => $parentLevel->value, ...$this->identity($parent)];
    }

    /**
     * Child levels offered as tabs under the current parent.
     *
     * @return list<string>
     */
    private function tabs(?LocationLevel $parentLevel): array
    {
        if ($parentLevel === null) {
            return [];
        }

        return array_map(fn (LocationLevel $child): string => $child->value, $parentLevel->childLevels());
    }

    /**
     * @return array{id: int, slug: string, name_bn: string, name_en: string}
     */
    private function identity(Model $row): array
    {
        return [
            'id' => (int) $row->getKey(),
            'slug' => (string) $row->getAttribute('slug'),
            'name_bn' => (string) $row->getAttribute('name_bn'),
            'name_en' => (string) $row->getAttribute('name_en'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(LocationLevel $level, Model $row): array
    {
        $childCount = array_sum(array_map(fn (string $relation): int => (int) $row->getAttribute("{$relation}_count"), $level->childRelations()));
        $blockingCount = array_sum(array_map(fn (string $relation): int => (int) $row->getAttribute("{$relation}_count"), $level->blockingRelations()));

        return [
            ...$this->identity($row),
            'is_active' => (bool) $row->getAttribute('is_active'),
            'sort_order' => (int) $row->getAttribute('sort_order'),
            'latitude' => $level->hasCoordinates() ? $row->getAttribute('latitude') : null,
            'longitude' => $level->hasCoordinates() ? $row->getAttribute('longitude') : null,
            'city_id' => $level->hasCityLink() ? $row->getAttribute('city_id') : null,
            'children_count' => $childCount,
            'properties_count' => (int) $row->getAttribute('properties_count'),
            'can_delete' => $blockingCount === 0,
        ];
    }

    /**
     * Ancestors of the current list, outermost first.
     *
     * @return list<array{level: string, id: int, slug: string, name_bn: string, name_en: string}>
     */
    private function breadcrumb(?LocationLevel $level, ?Model $row): array
    {
        $trail = [];

        while ($level !== null && $row !== null) {
            array_unshift($trail, ['level' => $level->value, ...$this->identity($row)]);

            $column = $level->parentColumn();
            $parentLevel = $level->parentLevel();
            $row = $column === null || $parentLevel === null ? null : $parentLevel->modelClass()::query()->find((int) $row->getAttribute($column));
            $level = $row === null ? null : $parentLevel;
        }

        return $trail;
    }

    /**
     * Cities of the district a list belongs to, for the optional city link on
     * upazila and area forms.
     *
     * @return list<array{id: int, name_bn: string, name_en: string}>
     */
    private function cityOptions(LocationLevel $level, ?Model $parent): array
    {
        if (! $level->hasCityLink() || $parent === null) {
            return [];
        }

        $districtId = $parent instanceof Upazila ? $parent->district_id : ($parent instanceof District ? $parent->id : null);

        if ($districtId === null) {
            return [];
        }

        $cities = City::query()->where('district_id', $districtId)->orderBy('sort_order')->orderBy('id')->get();

        return array_values($cities->map(fn (City $city): array => ['id' => $city->id, 'name_bn' => $city->name_bn, 'name_en' => $city->name_en])->all());
    }
}
