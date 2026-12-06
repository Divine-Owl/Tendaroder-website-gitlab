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
        // spec schema — concept/09-data-model.md (Approval_Snapshot)
        //
        // The number 000011 is L1's in the orchestration plan's migration
        // table (`.opencode/plans/2026-10-27-phases-3-8-orchestration.md`),
        // ratified on 27 Oct 2026: Phase 3 borrows it because the snapshot must
        // be frozen at the moment of approval and Phase 3 performs the first
        // approvals. See the Phase 3 master plan's section **The migration
        // number this phase borrows**.
        Schema::create('approval_snapshots', function (Blueprint $table) {
            $table->id();
            // The recorder's closed list — 'budget', 'event_vendor', 'content'
            // — is the integrity rule this column cannot express.
            $table->string('entity_type', 32);
            // No foreign key: the column points at budget_events, event_vendors
            // and the content table across three phases, and a constraint
            // cannot name three tables. The recorder's list is the rule.
            $table->unsignedBigInteger('entity_id');
            // The frozen copy of the entity as it stood at the approval.
            $table->json('data_frozen');
            $table->timestamp('approved_at');
            $table->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            // The Owner's report reads the snapshots by entity (Phase 6).
            $table->index(['entity_type', 'entity_id']);

            // No created_at/updated_at: `approved_at` is the row's own time,
            // and two time columns for one moment would invite the reader to
            // ask which of them is authoritative (the Audit_Log's shape).
            // No soft delete either: a snapshot is written once and never
            // removed, so `deleted_at` would be a column nothing may ever set.
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_snapshots');
    }
};
