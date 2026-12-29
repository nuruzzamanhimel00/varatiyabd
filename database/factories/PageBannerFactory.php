<?php

namespace Database\Factories;

use App\Enums\PageBannerKey;
use App\Models\PageBanner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageBanner>
 */
class PageBannerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => PageBannerKey::Properties,
            'is_visible' => true,
            'title' => ['bn' => 'পরীক্ষামূলক ব্যানার', 'en' => 'Test banner'],
            'subtitle' => ['bn' => 'ব্যানারের বিবরণ', 'en' => 'Banner text'],
            'art' => 'home',
            'image' => null,
        ];
    }
}
