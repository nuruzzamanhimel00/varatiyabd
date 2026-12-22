<?php

use App\Models\Area;
use App\Models\City;
use App\Models\District;
use App\Models\Division;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Models\Upazila;
use App\Services\ReferenceData;
use Database\Seeders\AttributeSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;

function seedCatalog(): void
{
    test()->seed([LocationSeeder::class, CategorySeeder::class, AttributeSeeder::class]);
}

it('seeds the 8 divisions and 64 districts', function (): void {
    $this->seed(LocationSeeder::class);

    expect(Division::count())->toBe(8)
        ->and(District::count())->toBe(64)
        ->and(Division::query()->orderBy('slug')->pluck('name_en')->all())->toBe([
            'Barishal', 'Chattogram', 'Dhaka', 'Khulna', 'Mymensingh', 'Rajshahi', 'Rangpur', 'Sylhet',
        ]);
});

it('seeds the expected districts per division', function (): void {
    $this->seed(LocationSeeder::class);

    $counts = Division::query()->withCount('districts')->pluck('districts_count', 'name_en')->all();

    expect($counts)->toBe([
        'Barishal' => 6, 'Chattogram' => 11, 'Dhaka' => 13, 'Khulna' => 10,
        'Mymensingh' => 4, 'Rajshahi' => 8, 'Rangpur' => 8, 'Sylhet' => 4,
    ]);
});

it('seeds curated cities, thanas and areas for Dhaka, Chattogram and Khulna', function (): void {
    $this->seed(LocationSeeder::class);

    foreach (['Dhaka', 'Chattogram', 'Khulna'] as $name) {
        $district = District::query()->where('name_en', $name)->firstOrFail();

        expect(City::where('district_id', $district->id)->count())->toBe(1)
            ->and(Upazila::where('district_id', $district->id)->count())->toBeGreaterThan(10);
    }

    $gulshan = Upazila::query()->where('slug', 'gulshan')->firstOrFail();

    expect($gulshan->name_bn)->toBe('গুলশান')
        ->and($gulshan->city?->name_en)->toBe('Dhaka')
        ->and(Area::where('upazila_id', $gulshan->id)->count())->toBeGreaterThan(2)
        ->and(Upazila::whereIn('slug', ['banani', 'uttara', 'mirpur', 'dhanmondi', 'mohammadpur', 'badda', 'vatara'])->count())->toBe(7)
        ->and(Area::where('slug', 'bashundhara-residential-area')->exists())->toBeTrue();
});

it('writes Bangla script for every seeded name_bn', function (): void {
    seedCatalog();

    foreach ([Division::class, District::class, City::class, Upazila::class, Area::class, PropertyCategory::class, PropertySubcategory::class, PropertyAttributeDefinition::class] as $model) {
        $column = $model === PropertyAttributeDefinition::class ? 'label_bn' : 'name_bn';

        $model::query()->pluck($column)->each(function (string $value) use ($model): void {
            expect(preg_match('/[\x{0980}-\x{09FF}]/u', $value))->toBe(1, "{$model}: {$value}");
        });
    }
});

it('seeds the four categories with the SRS subcategories', function (): void {
    $this->seed(CategorySeeder::class);

    expect(PropertyCategory::count())->toBe(4)
        ->and(PropertySubcategory::count())->toBe(22)
        ->and(PropertyCategory::query()->orderBy('sort_order')->pluck('slug')->all())->toBe(['residential', 'commercial', 'office', 'industrial'])
        ->and(PropertyCategory::where('slug', 'residential')->first()?->subcategories()->count())->toBe(8)
        ->and(PropertyCategory::query()->whereNull('icon')->count())->toBe(0);
});

it('only defines attributes of the supported types and never duplicates property columns', function (): void {
    seedCatalog();

    $columns = Schema::getColumnListing('properties');
    $reserved = [
        'bedrooms', 'bathrooms', 'balcony', 'floor', 'floor_number', 'total_floors', 'furnishing',
        'furnished', 'parking', 'has_parking', 'lift', 'has_lift', 'size', 'size_sqft', 'rent', 'monthly_rent',
    ];

    $definitions = PropertyAttributeDefinition::query()->get();

    expect($definitions)->not->toBeEmpty()
        ->and($definitions->pluck('type')->unique()->diff(['text', 'number', 'select', 'boolean'])->all())->toBe([])
        ->and($definitions->pluck('key')->intersect([...$columns, ...$reserved])->all())->toBe([]);

    $definitions->where('type', 'select')->each(function (PropertyAttributeDefinition $definition): void {
        expect($definition->options)->not->toBeEmpty();

        foreach ($definition->options as $option) {
            expect($option)->toHaveKeys(['value', 'label_bn', 'label_en']);
        }
    });

    $definitions->where('type', '!=', 'select')->each(fn (PropertyAttributeDefinition $definition) => expect($definition->options)->toBeNull());
});

it('is idempotent: running twice creates no duplicates', function (): void {
    seedCatalog();

    $counts = fn (): array => [
        Division::count(), District::count(), City::count(), Upazila::count(), Area::count(),
        PropertyCategory::count(), PropertySubcategory::count(), PropertyAttributeDefinition::count(),
    ];
    $before = $counts();

    seedCatalog();

    expect($counts())->toBe($before);
});

it('keeps admin choices such as is_active when re-seeded', function (): void {
    seedCatalog();

    Division::query()->where('slug', 'dhaka')->update(['is_active' => false]);
    PropertyCategory::query()->where('slug', 'office')->update(['is_active' => false]);

    seedCatalog();

    expect(Division::where('slug', 'dhaka')->value('is_active'))->toBeFalse()
        ->and(PropertyCategory::where('slug', 'office')->value('is_active'))->toBeFalse();
});

it('keeps slugs unique within their parent', function (): void {
    seedCatalog();

    expect(District::query()->selectRaw('division_id, slug, count(*) as c')->groupBy('division_id', 'slug')->having('c', '>', 1)->count())->toBe(0)
        ->and(Upazila::query()->selectRaw('district_id, slug, count(*) as c')->groupBy('district_id', 'slug')->having('c', '>', 1)->count())->toBe(0)
        ->and(Area::query()->selectRaw('upazila_id, slug, count(*) as c')->groupBy('upazila_id', 'slug')->having('c', '>', 1)->count())->toBe(0);
});

it('makes the seeded data visible through ReferenceData', function (): void {
    seedCatalog();

    $reference = app(ReferenceData::class);
    $dhaka = Division::where('slug', 'dhaka')->firstOrFail();

    expect($reference->divisions())->toHaveCount(8)
        ->and($reference->districts($dhaka->id))->toHaveCount(13)
        ->and($reference->categories())->toHaveCount(4)
        ->and($reference->categories()[0]['attributes'])->not->toBeEmpty();
});

it('seeds categories before attributes when run alone', function (): void {
    $this->seed(AttributeSeeder::class);

    expect(PropertyCategory::count())->toBe(4)
        ->and(PropertyAttributeDefinition::count())->toBeGreaterThan(20);
});
