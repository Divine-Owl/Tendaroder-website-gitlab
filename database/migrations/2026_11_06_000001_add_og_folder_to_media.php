<?php

use App\Enums\MediaFolder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The media `folder` enum gains the OG share-image folder (user decision
     * 2026-11-06: the Open Graph preview image lives in the media library).
     */
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->enum('folder', MediaFolder::cases())->change();
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->enum('folder', ['hero', 'katalog', 'galeri', 'promo', 'tentang'])->change();
        });
    }
};
