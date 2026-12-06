<?php

use App\Enums\JenisAcara;
use App\Enums\OrderKind;
use App\Enums\OrderStatus;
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
        // spec schema — concept/pages/booking.md:16-46,
        // concept/pages/consultation.md:17-31 and
        // concept/pages/inquiry-management.md:17-41
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            // The queue's kind filter: a booking or a consultation.
            $table->enum('jenis', OrderKind::cases())->index();
            // The Client who submitted it. The request refuses anything but
            // a Client; the column says whose order it is.
            $table->foreignId('client_id')->constrained('users')->restrictOnDelete();
            $table->index('client_id');
            $table->enum('status', OrderStatus::cases())
                ->default(OrderStatus::Diajukan->value)
                ->index();
            // The booking's facts.
            $table->enum('jenis_acara', JenisAcara::cases())->nullable();
            $table->date('tanggal_acara')->nullable();
            $table->string('lokasi')->nullable();
            // The consultation's three facts.
            $table->string('topik')->nullable();
            $table->string('preferensi_waktu')->nullable();
            // "Informasi tambahan" / "Kebutuhan singkat".
            $table->text('keterangan')->nullable();
            // The queue's reject reason.
            $table->text('alasan_penolakan')->nullable();
            // The event the order became, once.
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            // No `deleted_at`: the specification gives the queue no delete
            // action, so an order is never removed.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
