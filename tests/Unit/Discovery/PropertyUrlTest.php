<?php

use App\Models\Property;
use App\Support\PropertyUrl;

it('reads the leading id from an id or id-slug segment', function (string $segment, ?int $expected) {
    expect(PropertyUrl::idFrom($segment))->toBe($expected);
})->with([
    ['12', 12],
    ['12-two-bedroom-flat', 12],
    ['7-ফ্ল্যাট', 7],
    ['007', null],
    ['0', null],
    ['abc', null],
    ['-5', null],
    ['12abc', null],
    ['', null],
]);

it('builds the canonical id-slug segment', function () {
    $property = new Property(['slug' => 'flat-in-uttara']);
    $property->id = 42;

    expect(PropertyUrl::segment($property))->toBe('42-flat-in-uttara')
        ->and(PropertyUrl::isCanonical('42-flat-in-uttara', $property))->toBeTrue()
        ->and(PropertyUrl::isCanonical('42', $property))->toBeFalse()
        ->and(PropertyUrl::isCanonical('42-old-slug', $property))->toBeFalse();
});
