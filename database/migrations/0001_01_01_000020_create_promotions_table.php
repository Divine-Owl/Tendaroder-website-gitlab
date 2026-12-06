<?php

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
        // spec schema — concept/pages/promotions.md:10-24
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            // The fact behind the specification's badge: "10%", "Gratis".
            $table->string('potongan', 50)->nullable();
            $table->text('keterangan')->nullable();
            // The validity period — required, because a promotion without a
            // period can never be judged active or ended.
            $table->date('mulai');
            $table->date('selesai');
            // The home strip's order.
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
        Schema::dropIfExists('promotions');
    }
};
