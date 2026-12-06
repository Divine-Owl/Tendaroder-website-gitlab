<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The event's fuller brief (owner decision 2026-11-09).
 *
 * The vendor portal showed only the event's city and date. Staff field a
 * venue's exact address and the start time, so the portal can show a brief
 * the vendor can act on without calling.
 *
 * Both columns are nullable: an event planned before this migration (or one
 * whose venue/time is not yet locked) keeps the brief it always had.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // The exact venue address — a street and number, not the city.
            $table->string('alamat')->nullable()->after('lokasi');
            // The event's start time, "HH:MM" (24-hour).
            $table->time('jam_mulai')->nullable()->after('alamat');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['alamat', 'jam_mulai']);
        });
    }
};
