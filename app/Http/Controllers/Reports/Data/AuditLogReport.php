<?php

namespace App\Http\Controllers\Reports\Data;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The audit log's reading: the rows, their order and the accounts that
 * appear in them.
 *
 * The reading goes through the model's own guarded builder
 * (`App\Audit\AuditLogBuilder`), so the screen reads an append-only table
 * through the one query path that cannot mutate it.
 *
 * The three label maps live here, so the closed vocabulary is enumerated and
 * translated once: a view never invents a translation of an action, an
 * entity or a role.
 */
final class AuditLogReport
{
    /**
     * The rows on one page.
     *
     * The house's page size, and the master plan's R15.
     */
    public const PER_PAGE = 25;

    /**
     * The Indonesian label of every action of the closed vocabulary.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const ACTION_LABELS = [
        'buat' => ['id' => 'Buat', 'en' => 'Create'],
        'ubah' => ['id' => 'Ubah', 'en' => 'Update'],
        'hapus' => ['id' => 'Hapus', 'en' => 'Delete'],
        'setujui' => ['id' => 'Setujui', 'en' => 'Approve'],
        'tolak' => ['id' => 'Tolak', 'en' => 'Reject'],
        'revoke' => ['id' => 'Revoke', 'en' => 'Revoke'],
        'daftar' => ['id' => 'Daftar', 'en' => 'Register'],
        'masuk' => ['id' => 'Masuk', 'en' => 'Sign in'],
        'keluar' => ['id' => 'Keluar', 'en' => 'Sign out'],
        'impor' => ['id' => 'Impor', 'en' => 'Import'],
        'ekspor' => ['id' => 'Ekspor', 'en' => 'Export'],
        'backup' => ['id' => 'Backup', 'en' => 'Backup'],
    ];

    /**
     * The label of every entity of the closed vocabulary.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const ENTITY_LABELS = [
        'event' => ['id' => 'Event', 'en' => 'Event'],
        'vendor' => ['id' => 'Vendor', 'en' => 'Vendor'],
        'budget' => ['id' => 'Budget', 'en' => 'Budget'],
        'konten' => ['id' => 'Konten', 'en' => 'Content'],
        'media' => ['id' => 'Media', 'en' => 'Media'],
        'akun' => ['id' => 'Akun', 'en' => 'Account'],
        'konfigurasi' => ['id' => 'Konfigurasi', 'en' => 'Configuration'],
        // The vendor's own answer to an assignment (decision 2026-11-09), kept
        // apart from the vendor record so the two never blur in the filter.
        'event_vendor' => ['id' => 'Penugasan vendor', 'en' => 'Vendor assignment'],
        // The Manager-curated reviews on the public testimonials page (owner
        // decision 2026-11-09).
        'testimonial' => ['id' => 'Testimoni', 'en' => 'Testimonial'],
    ];

    /**
     * The label of every role the log can name.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const ROLE_LABELS = [
        'client' => ['id' => 'Client', 'en' => 'Client'],
        'staff' => ['id' => 'Staff', 'en' => 'Staff'],
        'manager' => ['id' => 'Manager', 'en' => 'Manager'],
        'owner' => ['id' => 'Owner', 'en' => 'Owner'],
        'web_manager' => ['id' => 'Web Manager', 'en' => 'Web Manager'],
        'vendor' => ['id' => 'Vendor', 'en' => 'Vendor'],
    ];

    /**
     * The accounts that appear in the log, keyed by their id.
     *
     * @var Collection<int, User>|null
     */
    private ?Collection $actors = null;

    public function __construct(private readonly AuditLogFilters $filters) {}

    /**
     * The filtered rows, newest first.
     *
     * The second key is not decoration: two rows in the same second — a loop
     * of account creations — must still have one stable order, or page 2
     * can repeat a row and drop another.
     */
    public function query(): Builder
    {
        $query = AuditLog::query();

        if ($this->filters->actor !== null) {
            $query->where('actor_id', $this->filters->actor);
        }

        if ($this->filters->entity !== null) {
            $query->where('entity', $this->filters->entity);
        }

        if ($this->filters->action !== null) {
            $query->where('action', $this->filters->action);
        }

        if ($this->filters->from !== null) {
            $query->whereDate('timestamp', '>=', $this->filters->from);
        }

        if ($this->filters->to !== null) {
            $query->whereDate('timestamp', '<=', $this->filters->to);
        }

        return $query->orderByDesc('timestamp')->orderByDesc('id');
    }

    /**
     * One page of the reading.
     */
    public function rows(): LengthAwarePaginator
    {
        return $this->query()->paginate(self::PER_PAGE);
    }

    /**
     * The accounts that appear in the log, keyed by their id.
     *
     * The actor filter offers only these: an account with no row in the log
     * is not a filter anyone can use. The same map resolves the name a row
     * shows, so the screen never asks the database per row.
     */
    public function actors(): Collection
    {
        if ($this->actors !== null) {
            return $this->actors;
        }

        $ids = AuditLog::query()->reorder()->distinct()->pluck('actor_id');

        return $this->actors = User::query()
            ->whereIn('id', $ids)
            ->orderBy('nama')
            ->orderBy('id')
            ->get(['id', 'nama', 'peran'])
            ->keyBy('id');
    }
}
