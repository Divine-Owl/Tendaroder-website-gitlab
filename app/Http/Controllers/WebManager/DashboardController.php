<?php

namespace App\Http\Controllers\WebManager;

use App\Dashboard\Metrics;
use App\Enums\AccountStatus;
use App\Enums\MediaFolder;
use App\Enums\Module;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Media;
use App\Models\User;
use App\Support\WebManagerNotice;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * The Web Manager's dashboard — "B1 · Ruang kendali"
 * (concept/pages/web-manager.md:67-77).
 *
 * The screen answers one question — what does the platform hold, and what
 * needs a person — in four blocks, in this order: the health ledger, the
 * backup band, the repair queue and the storage split per folder.
 *
 * **One read of the media rows.** The repair queue, the storage total and the
 * per-folder breakdown are three folds of the same `media` rows, read once
 * here. If each block queried for itself the queue could name a file the
 * total still counted, or the folder bars could add up to a total the ledger
 * disagrees with. The rows are read in one query and folded in PHP; the only
 * per-row question left is the disk check, which is a file question and not a
 * query.
 *
 * It is the platform role's screen: a Manager and a Marketing Staff account
 * hold the content module's write and are still refused here (ruling R23).
 */
class DashboardController extends Controller
{
    /**
     * How many rows the repair table names.
     *
     * The queue is a queue, not a report: twelve rows are enough to act on,
     * and the counts above the table say how many are left.
     */
    private const REPAIR_LIMIT = 12;

    /**
     * How many backup runs the strip draws.
     */
    private const BACKUP_STRIP = 14;

    /**
     * The page's bilingual copy: one map, one key per string, read through
     * tval() so no Indonesian literal renders on the English locale.
     *
     * The tab row's own labels live in
     * `web-manager/partials/admin-nav.blade.php`, because that row is shared
     * by every `/admin` screen.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'title' => ['id' => 'Dasbor Web Manager', 'en' => 'Web Manager dashboard'],
        'skip' => ['id' => 'Lewati ke konten', 'en' => 'Skip to content'],

        // 1. The health ledger.
        'healthHeading' => ['id' => 'Kesehatan platform', 'en' => 'Platform health'],
        'kpiMedia' => ['id' => 'Jumlah media', 'en' => 'Media count'],
        'kpiRepair' => ['id' => 'Perlu perbaikan', 'en' => 'Needs repair'],
        'kpiStorage' => ['id' => 'Ukuran penyimpanan', 'en' => 'Storage used'],
        'kpiPending' => ['id' => 'Konten menunggu persetujuan', 'en' => 'Content awaiting approval'],
        'labelledPlaceholder' => ['id' => 'berlabel contoh', 'en' => 'labelled placeholder'],

        // The accounts card that shares the ledger's section.
        'accountsHeading' => ['id' => 'Akun aktif', 'en' => 'Active accounts'],
        'accountsClient' => ['id' => 'Klien', 'en' => 'Client'],
        'accountsStaff' => ['id' => 'Staff', 'en' => 'Staff'],
        'accountsManager' => ['id' => 'Manager', 'en' => 'Manager'],

        // 2. The backup band.
        'backupHeading' => ['id' => 'Backup', 'en' => 'Backup'],
        'backupEmpty' => ['id' => 'Belum ada backup.', 'en' => 'No backups yet.'],
        'backupLast' => ['id' => 'Waktu terakhir', 'en' => 'Last time'],
        'backupSize' => ['id' => 'Ukuran', 'en' => 'Size'],
        'backupStatus' => ['id' => 'Status', 'en' => 'Status'],
        'backupFailedCount' => ['id' => 'Backup gagal', 'en' => 'Failed backups'],
        'backupSucceeded' => ['id' => 'berhasil', 'en' => 'succeeded'],
        'backupFailed' => ['id' => 'gagal', 'en' => 'failed'],
        'backupUnknown' => ['id' => 'tanpa status', 'en' => 'no status'],
        'backupStripHeading' => ['id' => '14 jalankan terakhir', 'en' => 'The last 14 runs'],
        'backupStripLabel' => ['id' => 'Empat belas backup terakhir; kegagalan ditandai', 'en' => 'The last fourteen backups; failures are marked'],
        'backupStripFailures' => ['id' => 'kegagalan', 'en' => 'failures'],
        'backupStripEmpty' => ['id' => 'Belum ada riwayat backup.', 'en' => 'No backup history yet.'],
        'backupStripDetails' => ['id' => 'Lihat riwayat jalankan', 'en' => 'See the run history'],
        'backupAttention' => ['id' => 'Backup gagal', 'en' => 'The backup failed'],
        'backupSeeHistory' => ['id' => 'Lihat riwayat', 'en' => 'See the history'],
        'runHeading' => ['id' => 'Jalankan', 'en' => 'Run'],

        // 3. The repair queue.
        'repairHeading' => ['id' => 'Antrean perbaikan', 'en' => 'Repair queue'],
        'repairNote' => [
            'id' => 'Berkas media yang tidak ada di disk, atau yang belum ber-alt.',
            'en' => 'Media files that are missing from the disk, or that have no alt text.',
        ],
        'repairBrokenCount' => ['id' => 'Berkas hilang', 'en' => 'Missing files'],
        'repairAltCount' => ['id' => 'Tanpa alt', 'en' => 'Missing alt'],
        'repairEmpty' => ['id' => 'Tidak ada yang perlu diperhatikan.', 'en' => 'Nothing needs attention.'],
        'colProblem' => ['id' => 'Masalah', 'en' => 'Problem'],
        'colFile' => ['id' => 'Berkas', 'en' => 'File'],
        'colFolder' => ['id' => 'Folder', 'en' => 'Folder'],
        'colSize' => ['id' => 'Ukuran', 'en' => 'Size'],
        'colDate' => ['id' => 'Tanggal', 'en' => 'Date'],
        'colAction' => ['id' => 'Aksi', 'en' => 'Action'],
        'actionOpen' => ['id' => 'Buka', 'en' => 'Open'],
        'problemBroken' => ['id' => 'berkas hilang', 'en' => 'file missing'],
        'problemAlt' => ['id' => 'alt kosong', 'en' => 'alt missing'],
        'repairSeeAll' => ['id' => 'Lihat pustaka media', 'en' => 'See the media library'],
        'repairTruncated' => ['id' => 'baris pertama', 'en' => 'first rows'],

        // 4. Storage by folder.
        'storageHeading' => ['id' => 'Penyimpanan per folder', 'en' => 'Storage by folder'],
        'storageNote' => [
            'id' => 'Nilai dalam MB, dibulatkan dari byte; total di atas tepat sampai byte.',
            'en' => 'Values in MB, rounded from bytes; the total above is exact to the byte.',
        ],
        'storageTotal' => ['id' => 'Total', 'en' => 'Total'],
        'storageEmpty' => ['id' => 'Belum ada media.', 'en' => 'No media yet.'],
        'storageChartLabel' => ['id' => 'Penyimpanan per folder (MB)', 'en' => 'Storage per folder (MB)'],

        // The review-mode block: the three operational screens this role may
        // read as redacted data for UI/UX analysis.
        'reviewHeading' => ['id' => 'Tinjau UI', 'en' => 'UI review'],
        'reviewNote' => [
            'id' => 'Buka dashboard operasional dalam mode tinjauan: nama dan nilai uang disamarkan, bentuk layar tetap utuh.',
            'en' => 'Open the operational dashboards in review mode: names and money amounts are redacted, the shape of the screen stays intact.',
        ],
        'reviewOwner' => ['id' => 'Dashboard Owner', 'en' => 'Owner dashboard'],
        'reviewStaff' => ['id' => 'Dashboard Manager/Staff', 'en' => 'Manager/Staff dashboard'],
        'reviewClient' => ['id' => 'Dashboard Client', 'en' => 'Client dashboard'],
        'reviewVendor' => ['id' => 'Portal vendor', 'en' => 'Vendor portal'],
    ];

    /**
     * The dashboard.
     *
     * Read is authorised here, on the server, on every request: the platform
     * role and the content module's read are two different questions, and
     * both must answer yes.
     */
    public function index(): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('read-module', Module::Content);

        // The media rows. One read for the whole page: the repair queue, the
        // storage total and the per-folder bars are three folds of these rows.
        $media = Media::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        // The broken rows: the ones whose file is not on their own disk. The
        // check is per file, so the rows are asked about their own path.
        $rusak = $media
            ->filter(fn (Media $row): bool => ! Storage::disk($row->disk)->exists($row->path))
            ->values();

        /** @var array<int|string, true> $rusakIds */
        $rusakIds = array_flip($rusak->pluck('id')->all());

        // The rows without alt text: the ones that bypassed the form, which
        // the form alone cannot find (ruling R7).
        $tanpaAlt = $media
            ->filter(fn (Media $row): bool => $row->alt_text === null)
            ->values();

        // The repair queue: the same rows again, one entry each, naming every
        // defect the row carries. Broken first, then the missing alt.
        $repairRows = $media
            ->filter(fn (Media $row): bool => array_key_exists($row->id, $rusakIds) || $row->alt_text === null)
            ->take(self::REPAIR_LIMIT)
            ->map(fn (Media $row): array => [
                'media' => $row,
                'masalah' => array_values(array_filter([
                    array_key_exists($row->id, $rusakIds) ? 'berkas' : null,
                    $row->alt_text === null ? 'alt' : null,
                ])),
            ])
            ->values();

        // The one storage total: the sum of the very rows above, so the ledger
        // and the folder bars cannot disagree.
        $totalBytes = (int) $media->sum('ukuran');

        $folderBytes = [];

        foreach (MediaFolder::cases() as $folder) {
            $folderBytes[$folder->value] = 0;
        }

        foreach ($media as $row) {
            $folder = $row->folder;

            if ($folder === null) {
                continue;
            }

            $folderBytes[$folder->value] = ($folderBytes[$folder->value] ?? 0) + (int) $row->ukuran;
        }

        // The chart wants whole numbers: MB, rounded from the same bytes. The
        // exact total is printed beside it, so the rounding never hides it.
        $folderRows = [];

        foreach (MediaFolder::cases() as $folder) {
            $folderRows[] = [
                // The label pair, not a translated string: the screen reads it
                // through tval() like every other word on the page.
                'label' => $folder->label(),
                'value' => (int) round(($folderBytes[$folder->value] ?? 0) / 1048576),
                'bytes' => $folderBytes[$folder->value] ?? 0,
            ];
        }

        // The backup band: the last run, whether it succeeded, how many runs
        // have failed, and the strip of the last fourteen. The history is the
        // `backup` audit rows.
        $backupTerakhir = AuditLog::query()
            ->where('action', 'backup')
            ->orderByDesc('timestamp')
            ->orderByDesc('id')
            ->first();

        $backupGagalCount = AuditLog::query()
            ->where('action', 'backup')
            ->where('after_value->status', 'gagal')
            ->count();

        // Oldest first, so the strip reads left to right like a timeline.
        $backupRuns = AuditLog::query()
            ->where('action', 'backup')
            ->orderByDesc('timestamp')
            ->orderByDesc('id')
            ->limit(self::BACKUP_STRIP)
            ->get()
            ->reverse()
            ->values();

        return view('web-manager.dashboard', [
            'copy' => self::COPY,
            'notice' => WebManagerNotice::current(),

            // 1. The health ledger.
            'mediaCount' => $media->count(),
            'contohCount' => $media->where('label_contoh', true)->count(),
            'rusakCount' => $rusak->count(),
            'ukuranTotal' => Media::formatUkuran($totalBytes),
            // The content waiting for the Owner's decision: the same aggregate
            // the owner's approval centre reads (Metrics::pending()).
            'kontenMenungguCount' => Metrics::pending()['content'],

            // The accounts the Web Manager administers
            // (concept/pages/web-manager.md:119-129).
            'clientCount' => $this->activeAccountCount(Role::Client),
            'staffCount' => $this->activeAccountCount(Role::Staff),
            'managerCount' => $this->activeAccountCount(Role::Manager),

            // 2. The backup band.
            'backupTerakhir' => $backupTerakhir,
            'backupGagalCount' => $backupGagalCount,
            'backupRuns' => $backupRuns,
            'backupStripLimit' => self::BACKUP_STRIP,

            // 3. The repair queue.
            'tanpaAltCount' => $tanpaAlt->count(),
            'repairRows' => $repairRows,
            'repairLimit' => self::REPAIR_LIMIT,

            // 4. Storage by folder.
            'folderRows' => $folderRows,

            // The review-mode block: the three operational screens, as a
            // "Tinjau UI" row of links. This dashboard is the platform role's
            // alone, so the links exist for nobody else.
            'reviewLinks' => $this->reviewLinks(),
        ]);
    }

    /**
     * The review screens, as a small block of links.
     *
     * The mode itself is a fact of the role (`ReviewMode::active`), so the
     * block carries no toggle: each link opens the screen with the redaction
     * already applied.
     *
     * @return list<array{url: string, label: array{id: string, en: string}}>
     */
    private function reviewLinks(): array
    {
        return [
            ['url' => route('owner.dashboard'), 'label' => self::COPY['reviewOwner']],
            ['url' => route('dashboard'), 'label' => self::COPY['reviewStaff']],
            ['url' => route('client.dashboard'), 'label' => self::COPY['reviewClient']],
            ['url' => route('vendor.dashboard'), 'label' => self::COPY['reviewVendor']],
        ];
    }

    /**
     * How many active accounts the given role holds.
     *
     * A revoked account is not counted: the card names the accounts that may
     * work today.
     */
    private function activeAccountCount(Role $role): int
    {
        return User::query()
            ->where('peran', $role)
            ->where('status', AccountStatus::Aktif)
            ->count();
    }
}
