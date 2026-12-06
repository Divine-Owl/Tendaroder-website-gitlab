<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The package tier now carries a size (4×6, 6×8, …) instead of a fixed
     * Basic/Standard/Premium set — user decision 2026-11-05.
     */
    public function up(): void
    {
        Schema::table('catalog_packages', function (Blueprint $table) {
            $table->string('tier', 255)->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('tier', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('catalog_packages', function (Blueprint $table) {
            $table->enum('tier', ['Basic', 'Standard', 'Premium'])->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->enum('tier', ['Basic', 'Standard', 'Premium'])->nullable()->change();
        });
    }
};
