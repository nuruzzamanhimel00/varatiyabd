<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CatalogSupport;
use App\Http\Requests\Catalog\CategoryRequest;
use App\Http\Requests\Catalog\MoveRequest;
use App\Http\Requests\Catalog\ToggleActiveRequest;
use App\Models\PropertyAttribute;
use App\Models\PropertyCategory;
use App\Services\ReferenceData;
use App\Support\ActivityLogger;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin CRUD for property categories (`/admin/property-categories`).
 * Subcategories and attribute definitions are managed from the category page
 * through SubcategoryController and AttributeDefinitionController.
 */
class CategoryController extends Controller
{
    private const PER_PAGE = 20;

    public function index(): Response
    {
        $categories = PropertyCategory::query()
            ->withCount(['subcategories', 'attributeDefinitions', 'properties' => fn ($query) => $query->withTrashed()])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->through(fn (PropertyCategory $category): array => $this->summary($category));

        return Inertia::render('admin/categories/index', [
            'categories' => $categories,
        ]);
    }

    public function show(PropertyCategory $category): Response
    {
        $category->loadCount(['subcategories', 'attributeDefinitions', 'properties' => fn ($query) => $query->withTrashed()]);

        $subcategories = $category->subcategories()
            ->withCount(['properties' => fn ($query) => $query->withTrashed()])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn ($subcategory): array => [
                'id' => $subcategory->id,
                'slug' => $subcategory->slug,
                'name_bn' => $subcategory->name_bn,
                'name_en' => $subcategory->name_en,
                'icon' => $subcategory->icon,
                'is_active' => $subcategory->is_active,
                'sort_order' => $subcategory->sort_order,
                'properties_count' => $subcategory->properties_count,
            ])->values()->all();

        $attributes = $category->attributeDefinitions()
            ->withCount('values')
            ->with('subcategories:id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn ($definition): array => [
                'id' => $definition->id,
                'key' => $definition->key,
                'label_bn' => $definition->label_bn,
                'label_en' => $definition->label_en,
                'type' => $definition->type,
                'options' => $definition->options,
                'is_required' => $definition->is_required,
                'is_filterable' => $definition->is_filterable,
                'is_active' => $definition->is_active,
                'sort_order' => $definition->sort_order,
                'values_count' => $definition->values_count,
                'subcategory_ids' => $definition->subcategories->pluck('id')->sort()->values()->all(),
            ])->values()->all();

        return Inertia::render('admin/categories/show', [
            'category' => $this->summary($category),
            'subcategories' => $subcategories,
            'attributes' => $attributes,
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $category = PropertyCategory::query()->create([
            'name_bn' => $data['name_bn'],
            'name_en' => $data['name_en'],
            'slug' => $data['slug'] ?? CatalogSupport::uniqueSlug(PropertyCategory::query(), $data['name_en']),
            'icon' => $data['icon'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => CatalogSupport::nextSortOrder(PropertyCategory::query()),
        ]);

        $this->recordChange($request, 'category.created', $category);

        return redirect(Locale::route('admin.categories.show', ['category' => $category->id]))
            ->with('success', __('catalog.flash.category_created'));
    }

    public function update(CategoryRequest $request, PropertyCategory $category): RedirectResponse
    {
        $data = $request->validated();

        $category->fill([
            'name_bn' => $data['name_bn'],
            'name_en' => $data['name_en'],
            'icon' => $data['icon'] ?? null,
        ]);

        if (isset($data['slug'])) {
            $category->slug = $data['slug'];
        }

        $category->save();

        $this->recordChange($request, 'category.updated', $category);

        return back()->with('success', __('catalog.flash.category_updated'));
    }

    public function destroy(Request $request, PropertyCategory $category): RedirectResponse
    {
        $blockedBy = $this->blockers($category);

        if ($blockedBy !== []) {
            return back()->with('error', __('catalog.flash.category_in_use', ['reasons' => implode(', ', $blockedBy)]));
        }

        $this->recordChange($request, 'category.deleted', $category);
        $category->delete();

        return redirect(Locale::route('admin.categories.index'))
            ->with('success', __('catalog.flash.category_deleted'));
    }

    public function toggle(ToggleActiveRequest $request, PropertyCategory $category): RedirectResponse
    {
        $category->is_active = $request->boolean('is_active');
        $category->save();

        $this->recordChange($request, $category->is_active ? 'category.activated' : 'category.deactivated', $category);

        return back()->with('success', __($category->is_active ? 'catalog.flash.category_activated' : 'catalog.flash.category_deactivated'));
    }

    public function move(MoveRequest $request, PropertyCategory $category): RedirectResponse
    {
        if (CatalogSupport::move(PropertyCategory::query(), $category, $request->string('direction')->toString())) {
            $this->recordChange($request, 'category.reordered', $category, ['direction' => $request->string('direction')->toString()]);
            app(ReferenceData::class)->forget();
        }

        return back();
    }

    /**
     * What still references the category, as human readable reasons.
     *
     * @return list<string>
     */
    private function blockers(PropertyCategory $category): array
    {
        $reasons = [];

        if ($category->subcategories()->exists()) {
            $reasons[] = __('catalog.blockers.subcategories');
        }

        if ($category->properties()->withTrashed()->exists()) {
            $reasons[] = __('catalog.blockers.properties');
        }

        if (PropertyAttribute::query()->whereIn('definition_id', $category->attributeDefinitions()->select('id'))->exists()) {
            $reasons[] = __('catalog.blockers.attribute_values');
        }

        return $reasons;
    }

    /**
     * Audit the change and drop the cached reference lists.
     *
     * @param  array<string, mixed>  $extra
     */
    private function recordChange(Request $request, string $action, PropertyCategory $category, array $extra = []): void
    {
        ActivityLogger::log($request->user(), $action, null, [
            'category_id' => $category->id,
            'slug' => $category->slug,
            'name_en' => $category->name_en,
            ...$extra,
        ]);

        app(ReferenceData::class)->forget();
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(PropertyCategory $category): array
    {
        return [
            'id' => $category->id,
            'slug' => $category->slug,
            'name_bn' => $category->name_bn,
            'name_en' => $category->name_en,
            'icon' => $category->icon,
            'is_active' => $category->is_active,
            'sort_order' => $category->sort_order,
            'subcategories_count' => $category->getAttribute('subcategories_count'),
            'attributes_count' => $category->getAttribute('attribute_definitions_count'),
            'properties_count' => $category->getAttribute('properties_count'),
        ];
    }
}
