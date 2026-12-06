<?php

use App\Enums\MediaFolder;
use App\Enums\MediaKind;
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
        // plan amendment to concept/09-data-model.md — the Media table behind
        // the Media Library (concept/pages/web-manager.md:79-102, ruling R6-R9)
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            // The uploaded filename, kept for display only.
            $table->string('nama');
            // The public URL's tail: media/{folder}/{ulid}.{ext}, written
            // once and claimed by one row — a replace overwrites this file
            // in place, so every page pointing at it follows (ruling R4).
            $table->string('path')->unique();
            $table->string('disk')->default('media');
            $table->string('mime_type');
            $table->string('ekstensi', 10);
            $table->unsignedBigInteger('ukuran');
            $table->enum('jenis', MediaKind::cases());
            $table->enum('folder', MediaFolder::cases());
            // Required by the upload form, nullable in the schema so the
            // integrity check can find a row written without it (ruling R7).
            $table->string('alt_text')->nullable();
            // Licensed stock is a placeholder until the Web Manager clears
            // the label (ruling R6, concept/11-ui-visual-direction.md:305-319).
            $table->boolean('label_contoh')->default(true);
            $table->unsignedInteger('lebar')->nullable();
            $table->unsignedInteger('tinggi')->nullable();
            // Media is never deleted with its uploader: accounts are revoked
            // rather than deleted, and an orphaned row is worse than a
            // refused delete.
            $table->foreignId('diunggah_oleh')->constrained('users')->restrictOnDelete();
            // Soft-deleted so the audit rows keep their referent (ruling R8).
            $table->softDeletes();
            $table->timestamps();

            $table->index(['jenis', 'folder']);
            $table->index('label_contoh');
        });
    }

    /**
     * Reverse the migrations.
     *
     * `konten_situs` (000013) references this table and is rolled back first.
     */
    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
