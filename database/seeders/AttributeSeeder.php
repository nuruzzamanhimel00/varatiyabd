<?php

namespace Database\Seeders;

use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Services\ReferenceData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds category-specific attribute definitions (SRS section 25.1).
 *
 * Only attributes that are not already real columns on `properties` are
 * defined; allowed types are text, number, select and boolean. Needs the
 * categories, so it runs CategorySeeder first when they are missing.
 *
 * An attribute may list `subcategories` (slugs of its own category) to appear
 * only for those subcategories; without the list it applies to the whole
 * category and any scope an admin set is left alone.
 *
 * Idempotent: matched on category + key; labels, type, options, order and the
 * listed subcategory scope are refreshed, `is_active` and admin-added
 * definitions are left alone.
 */
class AttributeSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array<string, list<array{key: string, label_bn: string, label_en: string, type: string, filterable: bool, options?: list<array{0: string, 1: string, 2: string}>, subcategories?: list<string>}>> $definitions */
        $definitions = require __DIR__.'/data/attributes.php';

        $categories = PropertyCategory::query()->whereIn('slug', array_keys($definitions))->pluck('id', 'slug');

        if ($categories->count() < count($definitions)) {
            $this->call(CategorySeeder::class);
            $categories = PropertyCategory::query()->whereIn('slug', array_keys($definitions))->pluck('id', 'slug');
        }

        DB::transaction(function () use ($definitions, $categories): void {
            foreach ($definitions as $categorySlug => $attributes) {
                $categoryId = $categories[$categorySlug];

                foreach ($attributes as $index => $attribute) {
                    $definition = PropertyAttributeDefinition::query()->updateOrCreate(
                        ['category_id' => $categoryId, 'key' => $attribute['key']],
                        [
                            'label_bn' => $attribute['label_bn'],
                            'label_en' => $attribute['label_en'],
                            'type' => $attribute['type'],
                            'options' => isset($attribute['options'])
                                ? array_map(fn (array $option): array => [
                                    'value' => $option[0],
                                    'label_bn' => $option[1],
                                    'label_en' => $option[2],
                                ], $attribute['options'])
                                : null,
                            'is_filterable' => $attribute['filterable'],
                            'sort_order' => $index + 1,
                        ],
                    );

                    $scopeIds = PropertySubcategory::query()
                        ->where('category_id', $categoryId)
                        ->whereIn('slug', $attribute['subcategories'] ?? [])
                        ->pluck('id')
                        ->all();

                    if ($scopeIds !== []) {
                        $definition->subcategories()->sync($scopeIds);
                    }
                }
            }
        });

        app(ReferenceData::class)->forget();
    }
}
