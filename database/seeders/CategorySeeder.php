<?php

namespace Database\Seeders;

use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Services\ReferenceData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the four property categories and their subcategories (SRS section 5).
 *
 * Idempotent: matched on slug (subcategories on category + slug); names, icon
 * and order are refreshed, `is_active` and admin-added rows are left alone.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        /** @var list<array{slug: string, name_bn: string, name_en: string, icon: string, subcategories: list<array{0: string, 1: string, 2: string, 3: string}>}> $categories */
        $categories = require __DIR__.'/data/categories.php';

        DB::transaction(function () use ($categories): void {
            foreach ($categories as $index => $row) {
                $category = PropertyCategory::query()->updateOrCreate(
                    ['slug' => $row['slug']],
                    [
                        'name_bn' => $row['name_bn'],
                        'name_en' => $row['name_en'],
                        'icon' => $row['icon'],
                        'sort_order' => $index + 1,
                    ],
                );

                foreach ($row['subcategories'] as $subIndex => [$slug, $nameBn, $nameEn, $icon]) {
                    PropertySubcategory::query()->updateOrCreate(
                        ['category_id' => $category->id, 'slug' => $slug],
                        [
                            'name_bn' => $nameBn,
                            'name_en' => $nameEn,
                            'icon' => $icon,
                            'sort_order' => $subIndex + 1,
                        ],
                    );
                }
            }
        });

        app(ReferenceData::class)->forget();
    }
}
