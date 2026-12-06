<?php

use App\Models\AuditLog;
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
        // spec schema — concept/09-data-model.md (Audit_Log, append-only)
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('timestamp');
            $table->foreignId('actor_id')->constrained('users');
            $table->string('actor_role');
            $table->enum('action', AuditLog::ACTIONS);
            $table->enum('entity', AuditLog::ENTITIES);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('before_value')->nullable();
            $table->json('after_value')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
