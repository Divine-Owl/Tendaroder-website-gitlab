<?php

namespace App\Audit;

use App\Models\AuditLog;
use App\Models\User;
use InvalidArgumentException;

class AuditLogger
{
    /**
     * Record one row in the append-only `audit_logs` table.
     *
     * This is the single write path every account/business action goes through,
     * so an action or entity outside the spec vocabulary fails loudly instead of
     * being silently recorded.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function record(
        User $actor,
        string $action,
        string $entity,
        ?int $entityId = null,
        ?array $before = null,
        ?array $after = null,
    ): AuditLog {
        if (! in_array($action, AuditLog::ACTIONS, true)) {
            throw new InvalidArgumentException("Unknown audit action [{$action}].");
        }

        if (! in_array($entity, AuditLog::ENTITIES, true)) {
            throw new InvalidArgumentException("Unknown audit entity [{$entity}].");
        }

        return AuditLog::create([
            'timestamp' => now(),
            'actor_id' => $actor->getKey(),
            'actor_role' => $actor->role()->value,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'before_value' => $before,
            'after_value' => $after,
        ]);
    }
}
