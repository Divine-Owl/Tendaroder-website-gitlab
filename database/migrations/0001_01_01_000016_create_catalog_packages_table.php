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
        // spec schema — concept/pages/catalogue.md:19-20
        Schema::create('catalog_packages', function (Blueprint $table) {
            $table->id();
            // A package belongs to its item: the item is removed, its tiers
            // go with it.
            $table->foreignId('catalog_item_id')->constrained('catalog_items')->cascadeOnDelete();
            $table->enum('tier', ['Basic', 'Standard', 'Premium']);
            // The price is a whole rupiah amount — never a decimal, never a
            // float.
            $table->unsignedBigInteger('harga');
            // The package's contents line.
            $table->string('keterangan')->nullable();
            $table->timestamps();

            // An item has at most one package per tier. The index is the
            // schema's rule, not the request's: two Basic packages are
            // refused here.
            $table->unique(['catalog_item_id', 'tier'], 'catalog_packages_item_tier_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalog_packages');
    }
};
