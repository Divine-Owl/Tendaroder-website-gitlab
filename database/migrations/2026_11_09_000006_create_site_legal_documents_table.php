<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The website's legal documents (owner decision 2026-11-09).
 *
 * Terms, privacy and license are no longer static placeholder pages: the
 * Owner or Manager updates them with the business's real data, and the
 * public pages render whatever is stored. Until a document is filled it is
 * simply not published.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_legal_documents', function (Blueprint $table) {
            $table->id();
            // terms | privacy | license.
            $table->string('doc_type', 20)->unique();
            // The heading, bilingual.
            $table->string('title_id')->nullable();
            $table->string('title_en')->nullable();
            // The body, bilingual. Null = not yet written.
            $table->longText('body_id')->nullable();
            $table->longText('body_en')->nullable();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_legal_documents');
    }
};
