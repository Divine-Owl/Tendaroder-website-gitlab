<?php

use App\Enums\EventStatus;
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
        // spec schema — concept/09-data-model.md (Event)
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('nama_event');
            $table->date('tanggal_event')->index();
            $table->string('lokasi');
            $table->text('deskripsi')->nullable();
            $table->enum('status_event', EventStatus::cases())
                ->default(EventStatus::Direncanakan->value)
                ->index();
            // The linked Client is optional; accounts are revoked rather than
            // deleted, so losing the reference must never block a deletion.
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
