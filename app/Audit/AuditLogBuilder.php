<?php

namespace App\Audit;

use Illuminate\Database\Eloquent\Builder;
use LogicException;

/**
 * Eloquent query builder for the append-only `audit_logs` table.
 *
 * `App\Models\AuditLog` guards every instance-level mutation; this builder
 * closes the same guarantee for every mutating operation reachable through
 * the query builder itself: bulk `update`, `delete`/`forceDelete`,
 * `increment`/`decrement` (and the `*Each` variants), `touch`, `upsert`
 * (which can overwrite rows through `ON DUPLICATE KEY UPDATE`),
 * `truncate` and `updateOrInsert`. Reads and inserts stay untouched: rows
 * are created only through `AuditLogger::record()`, and
 * `Model::create()` -> `save()` -> `performInsert` is not a builder
 * mutation.
 *
 * What still escapes PHP on purpose: raw SQL through the base query builder
 * (`toBase()`, `DB::table('audit_logs')`) cannot be intercepted in the
 * model layer. The database-level `INSERT`-only grant on `audit_logs` is the
 * ultimate defence and is Phase 7 work (concept/10-build-phases.md); this
 * builder completes the application layer only.
 *
 * @template TModelClass of \App\Models\AuditLog
 *
 * @extends Builder<TModelClass>
 */
class AuditLogBuilder extends Builder
{
    public function update(array $values): never
    {
        throw new LogicException('Audit_Log is append-only');
    }

    public function delete(): never
    {
        throw new LogicException('Audit_Log is append-only');
    }

    public function forceDelete(): never
    {
        throw new LogicException('Audit_Log is append-only');
    }

    public function increment($column, $amount = 1, array $extra = []): never
    {
        throw new LogicException('Audit_Log is append-only');
    }

    public function decrement($column, $amount = 1, array $extra = []): never
    {
        throw new LogicException('Audit_Log is append-only');
    }

    public function incrementEach(array $columns, array $extra = []): never
    {
        throw new LogicException('Audit_Log is append-only');
    }

    public function decrementEach(array $columns, array $extra = []): never
    {
        throw new LogicException('Audit_Log is append-only');
    }

    public function touch($column = null): never
    {
        throw new LogicException('Audit_Log is append-only');
    }

    public function upsert(array $values, $uniqueBy, $update = null): never
    {
        throw new LogicException('Audit_Log is append-only');
    }

    public function truncate(): never
    {
        throw new LogicException('Audit_Log is append-only');
    }

    public function updateOrInsert(array $attributes, array|callable $values = []): never
    {
        throw new LogicException('Audit_Log is append-only');
    }
}
