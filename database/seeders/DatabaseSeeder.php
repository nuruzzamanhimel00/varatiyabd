<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Reference data (locations, categories, attributes, landmarks) always. Outside production it also
     * adds the demo dataset: accounts (password 12345678), listings with photos, inquiries, reviews,
     * pages and so on, so a fresh `php artisan db:seed` gives a fully populated site to test.
     * In production only the reference data is seeded, never fake accounts.
     *
     * Model events stay on (no WithoutModelEvents) because the observers keep caches such as the
     * sitemap and the footer links in step with what the demo seeders write.
     */
    public function run(): void
    {
        $this->call([
            LocationSeeder::class,
            CategorySeeder::class,
            AttributeSeeder::class,
            PlaceSeeder::class,
        ]);

        if (app()->isProduction()) {
            return;
        }

        $this->call([
            DemoSeeder::class,
            DemoContentSeeder::class,
        ]);
    }
}
