<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Add the help folder to the media library (owner decision 2026-11-09).
 *
 * The wiki's step-by-step screenshots are filed under `bantuan`, so the
 * media table's folder enum must accept it.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE media MODIFY COLUMN folder ENUM('hero','katalog','galeri','promo','og','tentang','bantuan') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE media MODIFY COLUMN folder ENUM('hero','katalog','galeri','promo','og','tentang') NOT NULL");
    }
};
