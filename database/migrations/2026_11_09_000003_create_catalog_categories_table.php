<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The catalogue's categories (owner decision 2026-11-09).
 *
 * The public catalogue navigates by category, so the list lives in the
 * database rather than in a constant: the Manager creates and retires
 * categories as the business grows past tents into sound, food and the rest.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_categories', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            // Optional: an Indonesian-only category renders the same word on
            // both locales rather than an empty chip.
            $table->string('nama_en')->nullable();
            // The tab's address — one category, one URL segment.
            $table->string('slug')->unique();
            // The editorial order of the tabs.
            $table->unsignedSmallInteger('urutan')->default(0);
            // Retired, never deleted: an item whose category is gone would
            // have to be re-filed, and the audit log is the register of what
            // happened, not a cascade.
            $table->boolean('aktif')->default(true)->index();
            // The Manager who opened it, when one did: a category a vendor
            // proposed first has no creator yet.
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_categories');
    }
};
