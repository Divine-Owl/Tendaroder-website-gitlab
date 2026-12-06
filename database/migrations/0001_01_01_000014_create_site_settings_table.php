<?php

use App\Enums\SettingGroup;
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
        // plan amendment to concept/09-data-model.md — the key/value table the
        // configuration screen (concept/pages/web-manager.md:130-149) writes
        // and the SEO/maintenance routes read. The specification's own values
        // live in App\Models\SiteSetting::DEFAULTS, so no seeder is needed.
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            // The dotted name, e.g. `kontak.whatsapp` — one row per key.
            $table->string('kunci')->unique();
            $table->enum('kelompok', SettingGroup::cases());
            // A JSON column: a string, a boolean, a list or a map all fit,
            // and the model's cast is the only reader.
            $table->json('nilai')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * No table references this one, so it is rolled back first.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
