<?php

use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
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
        // spec schema — concept/09-data-model.md:105-135 (Konten_Situs), plus
        // this phase's `media_id` and five English columns (plan amendment 1),
        // plus the approval record Phase 5 planned for a later migration
        Schema::create('konten_situs', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', KontenJenis::cases());
            $table->string('slug');
            $table->string('judul');
            // The 1-2 sentence summary that also seeds the meta description
            // (concept/12-seo-content.md:92).
            $table->text('ringkasan');
            $table->longText('isi');
            // Only an article carries one of the three types; an area row
            // leaves it null.
            $table->enum('jenis_artikel', JenisArtikel::cases())->nullable();
            // Optional: a case study links to the recorded event it recaps.
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            // Optional: an area/district page hangs off its parent area.
            $table->foreignId('parent_id')->nullable()->constrained('konten_situs')->nullOnDelete();
            $table->enum('status', KontenStatus::cases())
                ->default(KontenStatus::Draf->value)
                ->index();
            $table->foreignId('penulis_id')->constrained('users')->restrictOnDelete();
            // The hero/OG image, always one from the Media Library
            // (concept/12-seo-content.md:92). The media row is soft-deleted,
            // so this resolves to the live row unless a caller asks for the
            // trashed one.
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            // English second: the hreflang pair and the translation check
            // need somewhere to read the English titles from
            // (concept/12-seo-content.md:102, concept/pages/web-manager.md:155).
            $table->string('judul_en')->nullable();
            $table->text('ringkasan_en')->nullable();
            $table->longText('isi_en')->nullable();
            $table->string('meta_title_en')->nullable();
            // The English description is as wide as the Indonesian one, so
            // the two columns share one width.
            $table->string('meta_description_en', 320)->nullable();
            // The approval record: who approved the row, when, and — for a
            // refusal — why (Phase 5's approval columns, moved here because
            // this table has not shipped yet). The approver's account may
            // go, so the reference is cleared rather than blocking it.
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_pada')->nullable();
            $table->text('catatan_penolakan')->nullable();
            $table->timestamps();

            // Unique per kind, because the slug tails two different URL
            // families: /areas/{slug} and /blog/{slug} (concept/09-data-model.md:110).
            $table->unique(['jenis', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * This table references `media` and `events`, so it is rolled back before
     * either of them — the reverse of its own migration number.
     */
    public function down(): void
    {
        Schema::dropIfExists('konten_situs');
    }
};
