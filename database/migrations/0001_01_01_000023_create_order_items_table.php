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
        // spec schema — concept/pages/booking.md:20-23
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            // The line belongs to its order.
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            // The checked line's package, when it is still there.
            $table->foreignId('catalog_package_id')->nullable()->constrained('catalog_packages')->nullOnDelete();
            // The snapshot of the item's name at submission: the line shows
            // what the Client saw, not what the catalogue says today.
            $table->string('nama_item');
            $table->enum('tier', ['Basic', 'Standard', 'Premium'])->nullable();
            // The snapshot of the example price the Client saw — a whole
            // rupiah amount.
            $table->unsignedBigInteger('harga_contoh')->nullable();
            // The queue sets the real quantity when it creates the event.
            $table->unsignedSmallInteger('jumlah')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
