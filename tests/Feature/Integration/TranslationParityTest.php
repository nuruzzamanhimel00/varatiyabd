<?php

it('has the same integration translation keys in English and Bangla, written in Bangla script', function (): void {
    $read = fn (string $language): array => json_decode(
        (string) file_get_contents(resource_path("js/i18n/modules/integration.{$language}.json")),
        true,
        512,
        JSON_THROW_ON_ERROR,
    );

    $english = $read('en');
    $bangla = $read('bn');

    expect(array_keys($bangla))->toEqualCanonicalizing(array_keys($english));

    foreach ($bangla as $key => $value) {
        expect(preg_match('/[\x{0980}-\x{09FF}]/u', $value))->toBe(1, "Bangla text missing for {$key}");
    }
});
