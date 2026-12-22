<?php

use App\Models\District;
use App\Models\Division;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Services\ReferenceData;

it('returns active categories with subcategories', function (): void {
    $category = PropertyCategory::factory()->create(['is_active' => true]);
    PropertySubcategory::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    PropertyCategory::factory()->create(['is_active' => false]);

    $data = app(ReferenceData::class)->categories();

    expect($data)->toHaveCount(1)
        ->and($data[0]['id'])->toBe($category->id)
        ->and($data[0]['subcategories'])->toHaveCount(1);
});

it('lists children of a location and refreshes after forget()', function (): void {
    $division = Division::factory()->create();
    District::factory()->create(['division_id' => $division->id]);
    $service = app(ReferenceData::class);

    expect($service->districts($division->id))->toHaveCount(1);

    District::factory()->create(['division_id' => $division->id]);
    expect($service->districts($division->id))->toHaveCount(1);

    $service->forget();
    expect($service->districts($division->id))->toHaveCount(2);
});
