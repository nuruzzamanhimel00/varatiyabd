<?php

use App\Enums\PlaceSource;
use App\Enums\PlaceStatus;
use App\Http\Requests\Property\PropertyFormRequest;
use App\Models\Place;
use Database\Seeders\PlaceSeeder;

it('seeds verified manual landmarks inside Bangladesh, idempotently', function (): void {
    $this->seed(PlaceSeeder::class);
    $count = Place::query()->count();
    $this->seed(PlaceSeeder::class);

    expect($count)->toBeGreaterThanOrEqual(20)
        ->and(Place::query()->count())->toBe($count)
        ->and(Place::query()->where('status', '!=', PlaceStatus::Verified->value)->count())->toBe(0)
        ->and(Place::query()->where('source', '!=', PlaceSource::Manual->value)->count())->toBe(0)
        ->and(Place::query()->publiclyVisible()->count())->toBe($count)
        ->and(Place::query()->where('source_note', '!=', 'approximate; verify before launch')->count())->toBe(0)
        ->and(Place::query()->whereNull('name_bn')->orWhereNull('name_en')->count())->toBe(0);

    foreach (Place::query()->get() as $place) {
        expect($place->latitude)->toBeBetween(PropertyFormRequest::LAT_MIN, PropertyFormRequest::LAT_MAX, $place->slug)
            ->and($place->longitude)->toBeBetween(PropertyFormRequest::LNG_MIN, PropertyFormRequest::LNG_MAX, $place->slug);
    }
});

it('does not undo an admin hiding a seeded place', function (): void {
    $this->seed(PlaceSeeder::class);
    Place::query()->where('slug', 'square-hospital')->update(['is_public' => false]);

    $this->seed(PlaceSeeder::class);

    expect(Place::query()->where('slug', 'square-hospital')->firstOrFail()->is_public)->toBeFalse();
});

it('covers Dhaka, Chattogram and Khulna', function (): void {
    $this->seed(PlaceSeeder::class);

    expect(Place::query()->whereBetween('latitude', [23.6, 23.9])->count())->toBeGreaterThan(10)
        ->and(Place::query()->whereBetween('latitude', [22.2, 22.5])->whereBetween('longitude', [91.7, 92.0])->count())->toBeGreaterThan(2)
        ->and(Place::query()->whereBetween('longitude', [89.4, 89.6])->count())->toBeGreaterThan(0);
});
