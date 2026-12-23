<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Reference data only (idempotent). No demo users or listings are seeded here.
        $this->call([
            LocationSeeder::class,
            CategorySeeder::class,
            AttributeSeeder::class,
            PlaceSeeder::class,
        ]);
    }
}
