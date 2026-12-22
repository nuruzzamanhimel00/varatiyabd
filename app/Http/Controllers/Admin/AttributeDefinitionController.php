<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\AttributeDefinitionRequest;
use App\Http\Requests\Catalog\CatalogSupport;
use App\Http\Requests\Catalog\MoveRequest;
use App\Http\Requests\Catalog\ToggleActiveRequest;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Services\ReferenceData;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Category-specific attribute definitions
 * (`/admin/property-categories/{category}/attributes`). The property form
 * renders text, number, select and boolean fields from these rows.
 */
class AttributeDefinitionController extends Controller
{
    public function store(AttributeDefinitionRequest $request, PropertyCategory $category): RedirectResponse
    {
        $data = $request->validated();

        $definition = $category->attributeDefinitions()->create([
            ...$this->fields($data),
            'key' => $data['key'],
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => CatalogSupport::nextSortOrder($category->attributeDefinitions()->getQuery()),
        ]);

        $definition->subcategories()->sync($this->subcategoryIds($data));

        $this->recordChange($request, 'attribute.created', $definition);

        return back()->with('success', __('catalog.flash.attribute_created'));
    }

    public function update(AttributeDefinitionRequest $request, PropertyCategory $category, PropertyAttributeDefinition $attribute): RedirectResponse
    {
        $this->ensureBelongs($category, $attribute);

        $data = $request->validated();

        $attribute->fill($this->fields($data))->save();
        $attribute->subcategories()->sync($this->subcategoryIds($data));

        $this->recordChange($request, 'attribute.updated', $attribute);

        return back()->with('success', __('catalog.flash.attribute_updated'));
    }

    public function destroy(Request $request, PropertyCategory $category, PropertyAttributeDefinition $attribute): RedirectResponse
    {
        $this->ensureBelongs($category, $attribute);

        if ($attribute->values()->exists()) {
            return back()->with('error', __('catalog.flash.attribute_in_use'));
        }

        $this->recordChange($request, 'attribute.deleted', $attribute);
        $attribute->delete();

        return back()->with('success', __('catalog.flash.attribute_deleted'));
    }

    public function toggle(ToggleActiveRequest $request, PropertyCategory $category, PropertyAttributeDefinition $attribute): RedirectResponse
    {
        $this->ensureBelongs($category, $attribute);

        $attribute->is_active = $request->boolean('is_active');
        $attribute->save();

        $this->recordChange($request, $attribute->is_active ? 'attribute.activated' : 'attribute.deactivated', $attribute);

        return back()->with('success', __($attribute->is_active ? 'catalog.flash.attribute_activated' : 'catalog.flash.attribute_deactivated'));
    }

    public function move(MoveRequest $request, PropertyCategory $category, PropertyAttributeDefinition $attribute): RedirectResponse
    {
        $this->ensureBelongs($category, $attribute);

        if (CatalogSupport::move($category->attributeDefinitions()->getQuery(), $attribute, $request->string('direction')->toString())) {
            $this->recordChange($request, 'attribute.reordered', $attribute, ['direction' => $request->string('direction')->toString()]);
        }

        return back();
    }

    /**
     * Columns an admin may change after creation.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function fields(array $data): array
    {
        $isSelect = $data['type'] === 'select';

        return [
            'label_bn' => $data['label_bn'],
            'label_en' => $data['label_en'],
            'type' => $data['type'],
            'options' => $isSelect
                ? array_values(array_map(fn (array $option): array => [
                    'value' => $option['value'],
                    'label_bn' => $option['label_bn'],
                    'label_en' => $option['label_en'],
                ], $data['options']))
                : null,
            'is_required' => (bool) ($data['is_required'] ?? false),
            'is_filterable' => (bool) ($data['is_filterable'] ?? false),
        ];
    }

    /**
     * Subcategories the definition is limited to (none: the whole category).
     *
     * @param  array<string, mixed>  $data
     * @return list<int>
     */
    private function subcategoryIds(array $data): array
    {
        return array_values(array_map('intval', (array) ($data['subcategory_ids'] ?? [])));
    }

    /**
     * The definition must belong to the category in the URL.
     */
    private function ensureBelongs(PropertyCategory $category, PropertyAttributeDefinition $attribute): void
    {
        abort_unless($attribute->category_id === $category->id, 404);
    }

    /**
     * Audit the change and drop the cached reference lists.
     *
     * @param  array<string, mixed>  $extra
     */
    private function recordChange(Request $request, string $action, PropertyAttributeDefinition $attribute, array $extra = []): void
    {
        ActivityLogger::log($request->user(), $action, null, [
            'category_id' => $attribute->category_id,
            'attribute_id' => $attribute->id,
            'key' => $attribute->key,
            ...$extra,
        ]);

        app(ReferenceData::class)->forget();
    }
}
