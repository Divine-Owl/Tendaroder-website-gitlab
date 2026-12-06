<?php

namespace App\Models;

use Database\Factories\ApprovalSnapshotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['entity_type', 'entity_id', 'data_frozen', 'approved_at', 'approved_by'])]
class ApprovalSnapshot extends Model
{
    /** @use HasFactory<ApprovalSnapshotFactory> */
    use HasFactory;

    /**
     * The table keeps its own `approved_at` column; it has no created_at or
     * updated_at, exactly as Audit_Log keeps its own `timestamp`.
     */
    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entity_type' => 'string',
            'entity_id' => 'integer',
            'data_frozen' => 'array',
            'approved_at' => 'datetime',
            'approved_by' => 'integer',
        ];
    }

    /**
     * The Owner who decided.
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * An approval snapshot is written once and never changed — not by the
     * Owner, not by the Web Manager (concept/09-data-model.md:198-204).
     *
     * These overrides close every instance-level mutating entry point
     * Eloquent offers: the named `update()`, the `save()` path through
     * `performUpdate()`, and the deletes (including `forceDelete()`).
     * Builder-level bulk operations (`ApprovalSnapshot::query()->update(...)`,
     * `->delete()`, `->upsert(...)`, `->truncate()`, ...) still escape PHP:
     * the database-level `INSERT`-only grant is the ultimate defence and is
     * Phase 7 work (concept/10-build-phases.md).
     *
     * Rows are only ever created through
     * `App\Approvals\ApprovalSnapshotRecorder::record()`.
     */
    public function update(array $attributes = [], array $options = []): never
    {
        throw new LogicException('The approval snapshot is immutable');
    }

    protected function performUpdate(Builder $query): never
    {
        throw new LogicException('The approval snapshot is immutable');
    }

    public function delete(): never
    {
        throw new LogicException('The approval snapshot is immutable');
    }

    public function forceDelete(): never
    {
        throw new LogicException('The approval snapshot is immutable');
    }
}
