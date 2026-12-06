<?php

namespace App\Approvals;

use App\Models\ApprovalSnapshot;
use App\Models\User;
use InvalidArgumentException;

/**
 * The single write path into the `approval_snapshots` table.
 *
 * Three callers exist for it, one per phase: Phase 3's vendor-cooperation
 * approvals, Phase 4's budget approvals and Phase 5's content approvals. They
 * share this recorder so that one vocabulary, one payload shape and one
 * immutability rule govern every frozen copy (concept/09-data-model.md:184-204).
 *
 * No caller may insert into the table directly: the model refuses every
 * mutation, and the entity type is a closed list, so a typo fails loudly here
 * rather than producing a snapshot nobody can read back.
 */
class ApprovalSnapshotRecorder
{
    /**
     * The entity types a snapshot may freeze.
     *
     * The column cannot carry this rule — it points at three different tables
     * across the three phases — so the recorder is where the list lives.
     *
     * @var list<string>
     */
    public const ENTITY_TYPES = ['budget', 'event_vendor', 'content'];

    /**
     * Freeze one entity as it stands at the moment of the approval.
     *
     * @param  array<string, mixed>  $dataFrozen  the entity's own facts, names included
     */
    public static function record(User $approver, string $entityType, int $entityId, array $dataFrozen): ApprovalSnapshot
    {
        if (! in_array($entityType, self::ENTITY_TYPES, true)) {
            throw new InvalidArgumentException("Unknown snapshot entity type [{$entityType}].");
        }

        return ApprovalSnapshot::create([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'data_frozen' => $dataFrozen,
            'approved_at' => now(),
            'approved_by' => $approver->getKey(),
        ]);
    }
}
