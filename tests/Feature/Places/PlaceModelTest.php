<?php

use App\Enums\PlaceCategory;
use App\Enums\PlaceSource;
use App\Enums\PlaceStatus;
use App\Models\Place;
use App\Services\Places\PlaceDuplicates;

it('shows only verified and public places to the public', function (): void {
    $visible = Place::factory()->create(['name_en' => 'Visible Hospital']);
    Place::factory()->pending()->create();
    Place::factory()->rejected()->create();
    Place::factory()->archived()->create();
    Place::factory()->hidden()->create();

    expect(Place::query()->publiclyVisible()->pluck('id')->all())->toBe([$visible->id]);
});

it('has the sixteen SRS categories and the ten everyday ones with TitleCase keys', function (): void {
    expect(PlaceCategory::cases())->toHaveCount(26)
        ->and(PlaceCategory::MetroStation->value)->toBe('metro_station')
        ->and(PlaceCategory::GovernmentOffice->value)->toBe('government_office')
        ->and(PlaceCategory::from('other'))->toBe(PlaceCategory::Other);
});

it('casts enums, coordinates and flags', function (): void {
    $place = Place::factory()->create(['latitude' => 23.7256, 'longitude' => 90.3978])->fresh();

    expect($place->category)->toBeInstanceOf(PlaceCategory::class)
        ->and($place->status)->toBe(PlaceStatus::Verified)
        ->and($place->source)->toBe(PlaceSource::Manual)
        ->and($place->latitude)->toBeFloat()
        ->and($place->is_public)->toBeTrue();
});

it('builds unique slugs and a fallback for Bangla-only names', function (): void {
    Place::factory()->create(['slug' => 'dhaka-medical-college']);

    expect(Place::uniqueSlug('Dhaka Medical College', null))->toBe('dhaka-medical-college-2')
        ->and(Place::uniqueSlug(null, null))->toBe('place');
});

it('falls back to the other language for the display name', function (): void {
    $place = new Place(['name_bn' => 'ঢাকা মেডিকেল কলেজ', 'name_en' => null]);

    expect($place->displayName('en'))->toBe('ঢাকা মেডিকেল কলেজ')
        ->and($place->displayName('bn'))->toBe('ঢাকা মেডিকেল কলেজ');
});

it('matches names with literal LIKE characters', function (): void {
    $literal = Place::factory()->create(['name_en' => '50%_off!market', 'name_bn' => null]);
    Place::factory()->create(['name_en' => '500 off market', 'name_bn' => null]);

    expect(Place::query()->nameContains('50%_off!')->pluck('id')->all())->toBe([$literal->id]);
});

it('normalises names for duplicate detection', function (): void {
    expect(PlaceDuplicates::normalise(' Dhaka  Medical-College. '))->toBe('dhakamedicalcollege')
        ->and(PlaceDuplicates::normalise('ঢাকা মেডিকেল কলেজ'))->toBe('ঢাকামেডিকেলকলেজ')
        ->and(PlaceDuplicates::keys('', null))->toBe([]);
});
