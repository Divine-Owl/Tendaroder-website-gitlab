<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The rate per square metre (rupiah/m²) that sizes build from — user
     * decision 2026-11-05 (Konvensional 45k, Serut 55k, Transparan 80k).
     */
    public function up(): void
    {
        Schema::table('catalog_items', function (Blueprint $table) {
            $table->unsignedBigInteger('harga_m2')->nullable()->after('ketersediaan');
        });
    }

    public function down(): void
    {
        Schema::table('catalog_items', function (Blueprint $table) {
            $table->dropColumn('harga_m2');
        });
    }
};
