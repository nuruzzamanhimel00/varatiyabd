<?php

namespace Database\Factories\Concerns;

use Illuminate\Support\Str;

/**
 * Bilingual (Bangla and English) names and ASCII-safe slugs for factories.
 */
trait FakesBangladeshNames
{
    /**
     * Pick a plausible Bangladesh place name.
     *
     * @return array{name_bn: string, name_en: string}
     */
    protected function placeName(): array
    {
        $places = [
            ['name_bn' => 'ঢাকা', 'name_en' => 'Dhaka'],
            ['name_bn' => 'মিরপুর', 'name_en' => 'Mirpur'],
            ['name_bn' => 'উত্তরা', 'name_en' => 'Uttara'],
            ['name_bn' => 'ধানমন্ডি', 'name_en' => 'Dhanmondi'],
            ['name_bn' => 'গুলশান', 'name_en' => 'Gulshan'],
            ['name_bn' => 'বনানী', 'name_en' => 'Banani'],
            ['name_bn' => 'মোহাম্মদপুর', 'name_en' => 'Mohammadpur'],
            ['name_bn' => 'চট্টগ্রাম', 'name_en' => 'Chattogram'],
            ['name_bn' => 'খুলনা', 'name_en' => 'Khulna'],
            ['name_bn' => 'রাজশাহী', 'name_en' => 'Rajshahi'],
            ['name_bn' => 'সিলেট', 'name_en' => 'Sylhet'],
            ['name_bn' => 'বরিশাল', 'name_en' => 'Barishal'],
            ['name_bn' => 'রংপুর', 'name_en' => 'Rangpur'],
            ['name_bn' => 'ময়মনসিংহ', 'name_en' => 'Mymensingh'],
            ['name_bn' => 'গাজীপুর', 'name_en' => 'Gazipur'],
        ];

        return fake()->randomElement($places);
    }

    /**
     * Build an ASCII slug that is unique across a factory run.
     */
    protected function uniqueSlug(string $english): string
    {
        return Str::slug($english).'-'.fake()->unique()->numberBetween(1, 99999999);
    }
}
