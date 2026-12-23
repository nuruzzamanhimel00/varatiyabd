<?php

use App\Models\Area;
use App\Models\Place;
use App\Services\Places\PlaceDuplicates;

beforeEach(function (): void {
    $this->finder = app(PlaceDuplicates::class);
});

it('finds the same name within the duplicate radius', function (): void {
    $existing = Place::factory()->at(23.7256, 90.3978)->create(['name_en' => 'Dhaka Medical College', 'name_bn' => null]);

    // About 110 m north.
    $found = $this->finder->find(null, 'dhaka medical-college', 23.7266, 90.3978);

    expect($found)->toHaveCount(1)
        ->and($found[0]['place']->is($existing))->toBeTrue()
        ->and($found[0]['reason'])->toBe('nearby')
        ->and($found[0]['distance_m'])->toBeBetween(90, 130);
});

it('ignores the same name beyond the radius and different names nearby', function (): void {
    Place::factory()->at(23.7256, 90.3978)->create(['name_en' => 'Dhaka Medical College', 'name_bn' => null]);

    // About 1.1 km away, and a different name next door.
    expect($this->finder->find(null, 'Dhaka Medical College', 23.7356, 90.3978))->toBe([])
        ->and($this->finder->find(null, 'Square Hospital', 23.7257, 90.3978))->toBe([]);
});

it('matches across the Bangla name too', function (): void {
    Place::factory()->at(23.7256, 90.3978)->create(['name_bn' => 'ঢাকা মেডিকেল কলেজ', 'name_en' => null]);

    expect($this->finder->find('ঢাকা  মেডিকেল কলেজ', null, 23.7258, 90.3979))->toHaveCount(1);
});

it('finds the same name in the same area even when far apart', function (): void {
    $area = Area::factory()->create();
    $existing = Place::factory()->at(23.8000, 90.4000)->create(['name_en' => 'Central Mosque', 'name_bn' => null, 'area_id' => $area->id]);

    $found = $this->finder->find(null, 'Central Mosque', 23.8300, 90.4300, $area->id);

    expect($found)->toHaveCount(1)
        ->and($found[0]['place']->is($existing))->toBeTrue()
        ->and($found[0]['reason'])->toBe('same_area');
});

it('only counts live places and can skip the place being edited', function (): void {
    Place::factory()->at(23.7256, 90.3978)->rejected()->create(['name_en' => 'Old Market', 'name_bn' => null]);
    Place::factory()->at(23.7256, 90.3978)->archived()->create(['name_en' => 'Old Market', 'name_bn' => null]);
    $pending = Place::factory()->at(23.7256, 90.3978)->pending()->create(['name_en' => 'Old Market', 'name_bn' => null]);

    expect($this->finder->find(null, 'Old Market', 23.7256, 90.3978))->toHaveCount(1)
        ->and($this->finder->find(null, 'Old Market', 23.7256, 90.3978, null, $pending->id))->toBe([]);
});
