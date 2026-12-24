<?php

use App\Models\Place;
use App\Services\Settings;

const DHAKA_BOX = 'bounds=23.6,90.3,23.9,90.5';

it('lists our own verified places of the asked kinds inside the map', function (): void {
    $hospital = Place::factory()->create(['category' => 'hospital', 'name_bn' => 'হাসপাতাল', 'name_en' => 'Hospital', 'latitude' => 23.7, 'longitude' => 90.4]);
    Place::factory()->create(['category' => 'mosque', 'latitude' => 23.7, 'longitude' => 90.4]);
    Place::factory()->create(['category' => 'hospital', 'latitude' => 22.3, 'longitude' => 91.8]);
    Place::factory()->pending()->create(['category' => 'hospital', 'latitude' => 23.7, 'longitude' => 90.4]);
    Place::factory()->hidden()->create(['category' => 'hospital', 'latitude' => 23.7, 'longitude' => 90.4]);

    $this->getJson('/map/places?'.DHAKA_BOX.'&categories=hospital,clinic,nonsense')->assertOk()->assertExactJson(['data' => [
        ['id' => $hospital->id, 'name' => 'হাসপাতাল', 'category' => 'hospital', 'lat' => 23.7, 'lng' => 90.4],
    ]]);
    $this->getJson('/en/map/places?'.DHAKA_BOX.'&categories=hospital')->assertJsonPath('data.0.name', 'Hospital');
});

it('needs a box and kinds', function (string $query): void {
    $this->getJson('/map/places?'.$query)->assertUnprocessable();
})->with([DHAKA_BOX, 'categories=hospital', 'bounds=1,2,3&categories=hospital', DHAKA_BOX.'&categories=Robert%27);']);

it('is gone while the admin has places switched off', function (): void {
    app(Settings::class)->update('map', ['poi' => false]);

    $this->getJson('/map/places?'.DHAKA_BOX.'&categories=hospital')->assertNotFound();
});
