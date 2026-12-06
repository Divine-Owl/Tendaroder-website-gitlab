<?php

namespace App\Models;

use App\Audit\AuditLogBuilder;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

#[Fillable([
    'timestamp',
    'actor_id',
    'actor_role',
    'action',
    'entity',
    'entity_id',
    'before_value',
    'after_value',
])]
#[UseEloquentBuilder(AuditLogBuilder::class)]
class AuditLog extends Model
{
    /**
     * The audit actions the spec allows (concept/09-data-model.md, Audit_Log).
     *
     * @var list<string>
     */
    public const ACTIONS = [
        'buat',
        'ubah',
        'hapus',
        'setujui',
        'tolak',
        'revoke',
        'daftar',
        'masuk',
        'keluar',
        'impor',
        'ekspor',
        'backup',
    ];

    /**
     * The auditable entities the spec allows (concept/09-data-model.md, Audit_Log).
     *
     * @var list<string>
     */
    public const ENTITIES = [
        'event',
        'vendor',
        'budget',
        'konten',
        'media',
        'akun',
        'konfigurasi',
        // The vendor's own answer to an assignment (owner decision
        // 2026-11-09): the relation row is audited under its own entity, so
        // the vendor's confirmation is never confused with the vendor
        // record's edits.
        'event_vendor',
        // The Manager-curated reviews on the public testimonials page (owner
        // decision 2026-11-09): the row is audited under its own entity, so a
        // testimonial's lifecycle is never confused with a `konten` row's.
        'testimonial',
    ];

    /**
     * The table keeps its own `timestamp` column; it has no created_at/updated_at.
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
            'timestamp' => 'datetime',
            'actor_role' => Role::class,
            'before_value' => 'array',
            'after_value' => 'array',
        ];
    }

    /**
     * Audit_Log is append-only — no update path may succeed.
     *
     * These overrides close every instance-level mutating entry point
     * Eloquent offers: the named `update()`, the `save()` path through
     * `performUpdate()`, deletes (including `forceDelete()`), and the
     * increment/decrement family. Builder-level bulk operations
     * (`AuditLog::query()->update(...)`, `->delete()`, `->upsert(...)`,
     * `->truncate()`, ...) are closed by `App\Audit\AuditLogBuilder`, which
     * this model uses for every query via `#[UseEloquentBuilder]`. Rows are
     * only ever created through `App\Audit\AuditLogger::record()`.
     *
     * Only raw SQL through the base query builder (`toBase()`,
     * `DB::table('audit_logs')`) still escapes PHP: the database-level
     * `INSERT`-only grant is the ultimate defence and is Phase 7 work
     * (concept/10-build-phases.md).
     */
    public function update(array $attributes = [], array $options = []): never
    {
        throw new LogicException('Audit_Log is append-only');
    }

    protected function performUpdate(Builder $query): never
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

    protected function incrementOrDecrement($column, $amount, $extra, $method): never
    {
        throw new LogicException('Audit_Log is append-only');
    }

    protected function incrementOrDecrementEach(array $columns, array $extra, string $method): never
    {
        throw new LogicException('Audit_Log is append-only');
    }
}
