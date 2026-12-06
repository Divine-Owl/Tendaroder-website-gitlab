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
     * Ships a clean build: only the three real business accounts, their
     * operational/business data, and the per-role help-center articles.
     */
    public function run(): void
    {
        $this->call([
            DemoOperationalSeeder::class,
            RealCatalogueSeeder::class,
            GalleryArchiveSeeder::class,
            WikiArticleSeeder::class,
            WikiScreenshotSeeder::class,
        ]);
    }
}
