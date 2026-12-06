<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // spec schema — concept/pages/gallery.md:27-33
        Schema::create('gallery_album_media', function (Blueprint $table) {
            $table->id();
            // The album is the governed unit, so its media rows follow it.
            $table->foreignId('gallery_album_id')->constrained('gallery_albums')->cascadeOnDelete();
            // A join row whose media is gone has nothing to show, so the
            // media goes with the row.
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            // The plate's order. The album's cover is the first frame
            // (`urutan` 0).
            $table->unsignedSmallInteger('urutan')->default(0);
            // The caption under one frame.
            $table->string('keterangan')->nullable();
            $table->timestamps();

            // The same photo twice in one album is refused — by the schema,
            // not by the request.
            $table->unique(['gallery_album_id', 'media_id'], 'gallery_album_media_album_media_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gallery_album_media');
    }
};
