<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Production-safe baseline: essential accounts (Owner, Manager, Dev) and
     * the public/catalog structure. Demo operational data is seeded separately
     * by DemoOperationalSeeder/DemoSeeder when needed.
     */
    public function run(): void
    {
        $this->call([
            EssentialAccountsSeeder::class,
            ProductionContentSeeder::class,
            RealCatalogueSeeder::class,
            GalleryArchiveSeeder::class,
            WikiArticleSeeder::class,
            WikiScreenshotSeeder::class,
        ]);
    }
}
