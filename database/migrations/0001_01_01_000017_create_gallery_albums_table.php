<?php

use App\Enums\JenisAcara;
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
        // spec schema — concept/pages/gallery.md:23-34
        Schema::create('gallery_albums', function (Blueprint $table) {
            $table->id();
            // A recorded album points at the event it documents; a
            // stand-alone album points at nothing.
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            // The four typed facts, filled only by a stand-alone album.
            $table->string('nama_acara')->nullable();
            // The gallery filter's value.
            $table->enum('jenis_acara', JenisAcara::cases())->nullable()->index();
            $table->date('tanggal_acara')->nullable();
            $table->string('lokasi')->nullable();
            // The album's caption.
            $table->text('keterangan')->nullable();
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
        Schema::dropIfExists('gallery_albums');
    }
};
