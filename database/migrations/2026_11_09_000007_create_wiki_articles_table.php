<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The per-role help center (owner decision 2026-11-09).
 *
 * Each account type has its own short guide — how to do the things that
 * role does on this site. Articles are bilingual and editable by the Web
 * Manager (they are site content), and are shown on the matching dashboard.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wiki_articles', function (Blueprint $table) {
            $table->id();
            // The role the article is for: owner | manager | staff | vendor |
            // client | web_manager. A staff article covers all staff.
            $table->string('audience', 20)->index();
            $table->string('slug')->unique();
            $table->string('title_id');
            $table->string('title_en');
            $table->longText('body_id');
            $table->longText('body_en');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->foreignId('penulis_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wiki_articles');
    }
};
