<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The step-by-step body of a help article (owner decision 2026-11-09).
 *
 * Each step is one numbered instruction, optionally illustrated by a
 * screenshot of the actual UI (a `Media` row). This is how a user who is
 * lost in the interface can follow along in detail: every step may carry
 * a picture of the screen it refers to.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wiki_article_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wiki_article_id')->constrained('wiki_articles')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0);
            // The instruction, bilingual.
            $table->string('text_id')->nullable();
            $table->string('text_en')->nullable();
            // The screenshot of the UI, when one illustrates the step.
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wiki_article_steps');
    }
};
