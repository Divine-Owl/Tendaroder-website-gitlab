<?php

use App\Enums\CatalogAvailability;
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
        // spec schema — concept/pages/catalogue.md:14-22
        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            // The slug is the anchor and the form value: one item, one URL.
            $table->string('slug')->unique();
            $table->text('deskripsi')->nullable();
            // The card's capacity/contents line.
            $table->string('kapasitas')->nullable();
            // The availability is a recorded fact, not a stock count: the
            // proposer states it and the Owner approves it with the row.
            $table->enum('ketersediaan', CatalogAvailability::cases())
                ->default(CatalogAvailability::Tersedia->value)
                ->index();
            // The card's photo is optional: a card without a photo renders a
            // labelled placeholder, and a Web Manager's clean-up must not
            // delete a public row.
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            // The editorial order of the catalogue grid.
            $table->unsignedSmallInteger('urutan')->default(0);
            // The governance the Owner's queue reads: one status, one author,
            // one approver.
            $table->enum('status', KontenStatus::cases())
                ->default(KontenStatus::Draf->value)
                ->index();
            $table->foreignId('penulis_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_pada')->nullable();
            $table->text('catatan_penolakan')->nullable();
            // The row is deactivated, never destroyed: the audit trail keeps
            // its referent.
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalog_items');
    }
};
