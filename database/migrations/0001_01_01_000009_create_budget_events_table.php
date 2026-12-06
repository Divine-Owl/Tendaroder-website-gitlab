<?php

use App\Enums\BudgetEventStatus;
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
        // spec schema — concept/09-data-model.md (Budget_Event), amended per the phase 4 plan
        Schema::create('budget_events', function (Blueprint $table) {
            $table->id();
            // The row is soft-deleted, so the FK is a safety net, not the mechanism.
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('nama_anggaran');
            $table->string('kategori_biaya');
            // Whole rupiah: never a fraction, never a negative.
            $table->unsignedBigInteger('anggaran');
            $table->text('keterangan')->nullable();
            $table->enum('status_budget', BudgetEventStatus::cases())
                ->default(BudgetEventStatus::MenungguPersetujuan->value)
                ->index();
            // The reason a rejection returns with (concept/07-budgeting.md:60).
            $table->text('catatan_penolakan')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budget_events');
    }
};
