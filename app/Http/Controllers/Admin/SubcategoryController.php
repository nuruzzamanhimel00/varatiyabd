<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CatalogSupport;
use App\Http\Requests\Catalog\MoveRequest;
use App\Http\Requests\Catalog\SubcategoryRequest;
use App\Http\Requests\Catalog\ToggleActiveRequest;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Services\ReferenceData;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Subcategories nested under a category
 * (`/admin/property-categories/{category}/subcategories`).
 */
class SubcategoryController extends Controller
{
    public function store(SubcategoryRequest $request, PropertyCategory $category): RedirectResponse
    {
        $data = $request->validated();

        $subcategory = $category->subcategories()->create([
            'name_bn' => $data['name_bn'],
            'name_en' => $data['name_en'],
            'slug' => $data['slug'] ?? CatalogSupport::uniqueSlug($category->subcategories()->getQuery(), $data['name_en']),
            'icon' => $data['icon'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => CatalogSupport::nextSortOrder($category->subcategories()->getQuery()),
        ]);

        $this->recordChange($request, 'subcategory.created', $subcategory);

        return back()->with('success', __('catalog.flash.subcategory_created'));
    }

    public function update(SubcategoryRequest $request, PropertyCategory $category, PropertySubcategory $subcategory): RedirectResponse
    {
        $this->ensureBelongs($category, $subcategory);

        $data = $request->validated();

        $subcategory->fill([
            'name_bn' => $data['name_bn'],
            'name_en' => $data['name_en'],
            'icon' => $data['icon'] ?? null,
        ]);

        if (isset($data['slug'])) {
            $subcategory->slug = $data['slug'];
        }

        $subcategory->save();

        $this->recordChange($request, 'subcategory.updated', $subcategory);

        return back()->with('success', __('catalog.flash.subcategory_updated'));
    }

    public function destroy(Request $request, PropertyCategory $category, PropertySubcategory $subcategory): RedirectResponse
    {
        $this->ensureBelongs($category, $subcategory);

        if ($subcategory->properties()->withTrashed()->exists()) {
            return back()->with('error', __('catalog.flash.subcategory_in_use'));
        }

        if ($subcategory->scopedAttributeDefinitions()->exists()) {
            return back()->with('error', __('catalog.flash.subcategory_has_attributes'));
        }

        $this->recordChange($request, 'subcategory.deleted', $subcategory);
        $subcategory->delete();

        return back()->with('success', __('catalog.flash.subcategory_deleted'));
    }

    public function toggle(ToggleActiveRequest $request, PropertyCategory $category, PropertySubcategory $subcategory): RedirectResponse
    {
        $this->ensureBelongs($category, $subcategory);

        $subcategory->is_active = $request->boolean('is_active');
        $subcategory->save();

        $this->recordChange($request, $subcategory->is_active ? 'subcategory.activated' : 'subcategory.deactivated', $subcategory);

        return back()->with('success', __($subcategory->is_active ? 'catalog.flash.subcategory_activated' : 'catalog.flash.subcategory_deactivated'));
    }

    public function move(MoveRequest $request, PropertyCategory $category, PropertySubcategory $subcategory): RedirectResponse
    {
        $this->ensureBelongs($category, $subcategory);

        if (CatalogSupport::move($category->subcategories()->getQuery(), $subcategory, $request->string('direction')->toString())) {
            $this->recordChange($request, 'subcategory.reordered', $subcategory, ['direction' => $request->string('direction')->toString()]);
        }

        return back();
    }

    /**
     * Scoped binding: the subcategory must live under the category in the URL.
     */
    private function ensureBelongs(PropertyCategory $category, PropertySubcategory $subcategory): void
    {
        abort_unless($subcategory->category_id === $category->id, 404);
    }

    /**
     * Audit the change and drop the cached reference lists.
     *
     * @param  array<string, mixed>  $extra
     */
    private function recordChange(Request $request, string $action, PropertySubcategory $subcategory, array $extra = []): void
    {
        ActivityLogger::log($request->user(), $action, null, [
            'category_id' => $subcategory->category_id,
            'subcategory_id' => $subcategory->id,
            'slug' => $subcategory->slug,
            'name_en' => $subcategory->name_en,
            ...$extra,
        ]);

        app(ReferenceData::class)->forget();
    }
}
