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
        // spec schema — concept/09-data-model.md (Pengeluaran), amended per the phase 4 plan
        Schema::create('pengeluaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_event_id')->constrained('budget_events')->cascadeOnDelete();
            $table->date('tanggal_pengeluaran')->index();
            // Whole rupiah: never a fraction, never a negative.
            $table->unsignedBigInteger('jumlah');
            $table->text('keterangan')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengeluaran');
    }
};
