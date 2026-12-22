<?php

namespace App\Services;

use App\Models\Area;
use App\Models\City;
use App\Models\District;
use App\Models\Division;
use App\Models\PropertyCategory;
use App\Models\Upazila;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cached, plain-array reference data (categories and the location tree).
 * Rows carry both `name_bn` and `name_en`; the UI picks by locale.
 * Anything that edits reference tables must call forget().
 */
final class ReferenceData
{
    private const TTL_SECONDS = 3600;

    private const PREFIX = 'varatiya:ref:';

    /**
     * Active categories with their active subcategories and attribute definitions.
     *
     * @return array<int, array<string, mixed>>
     */
    public function categories(): array
    {
        return $this->remember('categories', fn (): array => PropertyCategory::query()
            ->active()->ordered()
            ->with([
                'subcategories' => fn ($query) => $query->active()->ordered(),
                'attributeDefinitions' => fn ($query) => $query->active()->orderBy('sort_order')->with('subcategories:id'),
            ])
            ->get()
            ->map(fn (PropertyCategory $category): array => [
                'id' => $category->id,
                'slug' => $category->slug,
                'icon' => $category->icon,
                'name_bn' => $category->name_bn,
                'name_en' => $category->name_en,
                'subcategories' => $category->subcategories->map(fn ($sub): array => [
                    'id' => $sub->id,
                    'category_id' => $sub->category_id,
                    'slug' => $sub->slug,
                    'name_bn' => $sub->name_bn,
                    'name_en' => $sub->name_en,
                ])->values()->all(),
                'attributes' => $category->attributeDefinitions->map(fn ($definition): array => [
                    'id' => $definition->id,
                    'key' => $definition->key,
                    'label_bn' => $definition->label_bn,
                    'label_en' => $definition->label_en,
                    'type' => $definition->type,
                    'options' => $definition->options,
                    'is_required' => $definition->is_required,
                    'is_filterable' => $definition->is_filterable,
                    'subcategory_ids' => $definition->subcategories->pluck('id')->map(fn ($id): int => (int) $id)->sort()->values()->all(),
                ])->values()->all(),
            ])->values()->all());
    }

    /**
     * Active attribute definitions that apply to a category and, when given,
     * a subcategory. A definition without `subcategory_ids` applies to every
     * subcategory (and to a listing without one); a scoped definition applies
     * only to its own subcategories.
     *
     * @return list<array<string, mixed>>
     */
    public function attributesFor(int $categoryId, ?int $subcategoryId): array
    {
        foreach ($this->categories() as $category) {
            if ($category['id'] !== $categoryId) {
                continue;
            }

            return array_values(array_filter(
                (array) $category['attributes'],
                fn (array $definition): bool => $this->appliesTo($definition, $subcategoryId),
            ));
        }

        return [];
    }

    /**
     * Active definitions of the category regardless of subcategory scope.
     *
     * @return list<array<string, mixed>>
     */
    public function allAttributesOf(int $categoryId): array
    {
        foreach ($this->categories() as $category) {
            if ($category['id'] === $categoryId) {
                return array_values((array) $category['attributes']);
            }
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function appliesTo(array $definition, ?int $subcategoryId): bool
    {
        $scoped = (array) ($definition['subcategory_ids'] ?? []);

        return $scoped === [] || ($subcategoryId !== null && in_array($subcategoryId, $scoped, true));
    }

    /**
     * @return list<array{id: int, slug: string, name_bn: string, name_en: string}>
     */
    public function divisions(): array
    {
        return $this->remember('divisions', fn (): array => $this->rows(Division::query()->active()->ordered()->get()));
    }

    /**
     * @return list<array{id: int, slug: string, name_bn: string, name_en: string}>
     */
    public function districts(int $divisionId): array
    {
        return $this->remember("districts:{$divisionId}", fn (): array => $this->rows(
            District::query()->where('division_id', $divisionId)->active()->ordered()->get(),
        ));
    }

    /**
     * @return list<array{id: int, slug: string, name_bn: string, name_en: string}>
     */
    public function cities(int $districtId): array
    {
        return $this->remember("cities:{$districtId}", fn (): array => $this->rows(
            City::query()->where('district_id', $districtId)->active()->ordered()->get(),
        ));
    }

    /**
     * @return list<array{id: int, slug: string, name_bn: string, name_en: string}>
     */
    public function upazilas(int $districtId): array
    {
        return $this->remember("upazilas:{$districtId}", fn (): array => $this->rows(
            Upazila::query()->where('district_id', $districtId)->active()->ordered()->get(),
        ));
    }

    /**
     * @return list<array{id: int, slug: string, name_bn: string, name_en: string}>
     */
    public function areas(int $upazilaId): array
    {
        return $this->remember("areas:{$upazilaId}", fn (): array => $this->rows(
            Area::query()->where('upazila_id', $upazilaId)->active()->ordered()->get(),
        ));
    }

    /**
     * Drop every cached reference list (call after any admin edit).
     */
    public function forget(): void
    {
        Cache::forget(self::PREFIX.'version');
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function remember(string $key, Closure $callback): mixed
    {
        $version = Cache::rememberForever(self::PREFIX.'version', fn (): string => uniqid('', true));

        return Cache::remember(self::PREFIX.$version.':'.$key, self::TTL_SECONDS, $callback);
    }

    /**
     * @param  iterable<int, Division|District|City|Upazila|Area>  $models
     * @return list<array{id: int, slug: string, name_bn: string, name_en: string}>
     */
    private function rows(iterable $models): array
    {
        $rows = [];

        foreach ($models as $model) {
            $rows[] = [
                'id' => $model->id,
                'slug' => $model->slug,
                'name_bn' => $model->name_bn,
                'name_en' => $model->name_en,
            ];
        }

        return $rows;
    }
}
