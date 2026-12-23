<?php

use App\Models\Area;
use App\Models\Place;

function suggestNames(mixed $test, string $query): array
{
    return collect($test->getJson('/places/suggest?'.http_build_query(['q' => $query]))->assertOk()->json('data'))
        ->pluck('name_en')
        ->all();
}

it('suggests verified public places to guests by English and Bangla name', function (): void {
    Place::factory()->create(['name_en' => 'Dhaka Medical College', 'name_bn' => 'ঢাকা মেডিকেল কলেজ']);
    Place::factory()->create(['name_en' => 'Square Hospital', 'name_bn' => 'স্কয়ার হাসপাতাল']);

    expect(suggestNames($this, 'medical'))->toBe(['Dhaka Medical College'])
        ->and(suggestNames($this, 'MEDICAL'))->toBe(['Dhaka Medical College'])
        ->and(suggestNames($this, 'হাসপাতাল'))->toBe(['Square Hospital'])
        ->and(suggestNames($this, 'মেডিকেল'))->toBe(['Dhaka Medical College']);
});

it('never suggests places that are not verified and public', function (): void {
    Place::factory()->pending()->create(['name_en' => 'Pending Hospital']);
    Place::factory()->rejected()->create(['name_en' => 'Rejected Hospital']);
    Place::factory()->archived()->create(['name_en' => 'Archived Hospital']);
    Place::factory()->hidden()->create(['name_en' => 'Hidden Hospital']);
    Place::factory()->create(['name_en' => 'Open Hospital']);

    expect(suggestNames($this, 'hospital'))->toBe(['Open Hospital']);
});

it('treats percent, underscore and bang as plain characters', function (string $query, array $expected): void {
    Place::factory()->create(['name_en' => '100% Fresh', 'name_bn' => null]);
    Place::factory()->create(['name_en' => 'A_B Market', 'name_bn' => null]);
    Place::factory()->create(['name_en' => 'Wow! Mall', 'name_bn' => null]);
    Place::factory()->create(['name_en' => 'AxB Market', 'name_bn' => null]);
    Place::factory()->create(['name_en' => '1000 Fresh', 'name_bn' => null]);

    expect(suggestNames($this, $query))->toBe($expected);
})->with([
    'percent' => ['100%', ['100% Fresh']],
    'underscore' => ['A_B', ['A_B Market']],
    'bang' => ['Wow!', ['Wow! Mall']],
    'only wildcards' => ['%%', []],
    'single underscore pair' => ['__', []],
]);

it('ranks names that start with the text first and caps the list', function (): void {
    foreach (range(1, 12) as $number) {
        Place::factory()->create(['name_en' => sprintf('Mosque %02d', $number), 'name_bn' => null]);
    }

    Place::factory()->create(['name_en' => 'Baitul Mosque', 'name_bn' => null]);

    $names = suggestNames($this, 'mosque');

    expect($names)->toHaveCount(8)
        ->and($names[0])->toBe('Mosque 01');
});

it('answers an empty list for missing or too short text', function (): void {
    Place::factory()->create(['name_en' => 'Mosque']);

    expect(suggestNames($this, ''))->toBe([])
        ->and(suggestNames($this, 'm'))->toBe([])
        ->and($this->getJson('/places/suggest')->assertOk()->json('data'))->toBe([])
        ->and($this->getJson('/places/suggest?q[]=x')->assertOk()->json('data'))->toBe([]);
});

it('returns public fields only, with the area name', function (): void {
    $area = Area::factory()->create(['name_en' => 'Shahbag', 'name_bn' => 'শাহবাগ']);
    $place = Place::factory()->suggestedBy()->verified()->create(['name_en' => 'Dhaka Medical College', 'area_id' => $area->id, 'source_note' => 'secret note', 'submitter_note' => 'private']);

    $row = $this->getJson('/places/suggest?q=medical')->json('data.0');

    expect($row)->toEqual([
        'id' => $place->id,
        'slug' => $place->slug,
        'name_bn' => $place->name_bn,
        'name_en' => 'Dhaka Medical College',
        'category' => $place->category->value,
        'latitude' => $place->latitude,
        'longitude' => $place->longitude,
        'location' => ['name_bn' => 'শাহবাগ', 'name_en' => 'Shahbag'],
    ]);
});

it('works under the English prefix and is throttled in its own bucket', function (): void {
    Place::factory()->create(['name_en' => 'Dhaka Medical College']);

    $this->getJson('/en/places/suggest?q=dhaka')->assertOk()->assertJsonCount(1, 'data');

    foreach (range(1, 59) as $attempt) {
        $this->getJson('/places/suggest?q=dhaka')->assertOk();
    }

    $this->getJson('/places/suggest?q=dhaka')->assertStatus(429);
    $this->getJson('/properties')->assertSuccessful();
});
