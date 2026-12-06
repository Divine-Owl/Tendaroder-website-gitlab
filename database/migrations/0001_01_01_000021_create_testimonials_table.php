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
        // spec schema — concept/pages/testimonials.md:10-21
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            // The quote.
            $table->text('kutipan');
            // Who said it — not the row's author, which is the account that
            // proposed the quote.
            $table->string('pemberi');
            // "HRD, perusahaan swasta".
            $table->string('konteks')->nullable();
            // The rail's order.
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
        Schema::dropIfExists('testimonials');
    }
};
