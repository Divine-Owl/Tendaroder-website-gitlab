<?php

namespace App\Http\Controllers\WebManager;

use App\Audit\AuditLogger;
use App\Enums\Module;
use App\Enums\SettingGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\WebManager\ToggleMaintenanceRequest;
use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\BackupDumper;
use App\Support\DataExporter;
use App\Support\IntegrityChecker;
use App\Support\WebManagerNotice;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The maintenance screen (concept/pages/web-manager.md:151-166).
 *
 * Five actions — clear the cache, run a backup, export the data, toggle the
 * maintenance mode — and three integrity checks. Every action writes its own
 * audit row in the same transaction as the change it describes; the two
 * file-backed actions write the file first, because the archive is the
 * valuable artefact and a failed file must leave no row behind.
 *
 * The screen is the platform role's own: a Manager and a Marketing Staff
 * account hold the Content module's write and are still refused here
 * (ruling R23). Every action asks for two gates — the platform role and the
 * module's read or write — and the request carries the same two gates, so a
 * crafted POST with no form is refused before validation.
 */
class MaintenanceController extends Controller
{
    /**
     * How many backup runs the history shows.
     */
    private const HISTORY_LIMIT = 10;

    /**
     * The setting that holds the maintenance mode.
     */
    private const MODE_KEY = 'situs.mode_pemeliharaan';

    /**
     * The maintenance screen.
     *
     * Read is authorised here, on the server, on every request: the platform
     * role and the content module's read are two different questions, and
     * both must answer yes.
     */
    public function index(): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('read-module', Module::Content);

        return view('web-manager.maintenance.index', [
            // The three integrity blocks: a count and at most ten rows each.
            'tanpaAlt' => IntegrityChecker::mediaTanpaAlt(),
            'tautanRusak' => IntegrityChecker::tautanRusak(),
            'tanpaTerjemahan' => IntegrityChecker::tanpaTerjemahan(),
            // The history is the `backup` audit rows, newest first.
            'riwayat' => $this->backupRows(),
            'backupTerakhir' => $this->lastSuccessfulBackup(),
            // The mode itself: a setting, never `artisan down` (ruling R14).
            'mode' => (bool) SiteSetting::get(self::MODE_KEY, false),
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * Clear the public cache and the compiled views.
     *
     * `Cache::flush()` is the whole cache store. The session driver is also
     * `database`, but sessions live in their own table and nothing here
     * flushes them: a cleared cache must never sign an account out.
     */
    public function clearCache(): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();

        Cache::flush();
        Artisan::call('view:clear');

        DB::transaction(function () use ($actor): void {
            AuditLogger::record($actor, 'ubah', 'konfigurasi', null, null, [
                'cache_publik' => 'dibersihkan',
                'tampilan_terkompilasi' => 'dibersihkan',
            ]);
        });

        WebManagerNotice::flash(WebManagerNotice::CACHE_DIBERSIHKAN);

        return redirect()->route('admin.maintenance.index');
    }

    /**
     * Run a manual backup.
     *
     * The file comes first and the audit row second: a dump that failed
     * leaves nothing behind, and a dump that succeeded keeps its archive
     * even if the row could not be written — the exception surfaces in that
     * case, so the gap is never silent.
     */
    public function backup(BackupDumper $dumper): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();

        try {
            $hasil = $dumper->run();
        } catch (\Throwable $e) {
            // The reason never carries a credential or a whole SQL statement.
            AuditLogger::record($actor, 'backup', 'konfigurasi', null, null, [
                'status' => 'gagal',
                'alasan' => class_basename($e).': '.Str::limit($e->getMessage(), 160),
            ]);

            WebManagerNotice::flash(WebManagerNotice::BACKUP_GAGAL);

            return redirect()->route('admin.maintenance.index');
        }

        DB::transaction(function () use ($actor, $hasil): void {
            AuditLogger::record($actor, 'backup', 'konfigurasi', null, null, [
                'berkas' => $hasil['berkas'],
                'ukuran' => $hasil['ukuran'],
                'tabel' => $hasil['tabel'],
                'status' => 'berhasil',
            ]);
        });

        WebManagerNotice::flash(WebManagerNotice::BACKUP_BERHASIL);

        return redirect()->route('admin.maintenance.index');
    }

    /**
     * Export the platform's non-business data as a JSON archive.
     *
     * The export carries settings, content, media metadata and the redirect
     * map — and no account, event, vendor or budget row. The Web Manager's
     * authority is the platform, not the business data.
     */
    public function export(DataExporter $exporter): BinaryFileResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();

        $hasil = $exporter->run();

        DB::transaction(function () use ($actor, $hasil): void {
            AuditLogger::record($actor, 'ekspor', 'konfigurasi', null, null, [
                'berkas' => $hasil['berkas'],
                'ukuran' => $hasil['ukuran'],
                'bagian' => $hasil['bagian'],
            ]);
        });

        WebManagerNotice::flash(WebManagerNotice::EKSPOR_BERHASIL);

        return response()->download(
            Storage::disk('local')->path($hasil['berkas']),
            basename($hasil['berkas']),
            ['Content-Type' => 'application/json'],
        );
    }

    /**
     * Switch the maintenance mode on or off.
     *
     * A toggle that changes nothing writes no row and flashes nothing: a log
     * that fills with unchanged saves makes the Owner's filters useless.
     */
    public function toggleMode(ToggleMaintenanceRequest $request): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();
        $sebelum = (bool) SiteSetting::get(self::MODE_KEY, false);
        $sesudah = $request->boolean('aktif');

        if ($sebelum !== $sesudah) {
            DB::transaction(function () use ($actor, $sebelum, $sesudah): void {
                SiteSetting::put(self::MODE_KEY, $sesudah, SettingGroup::Pemeliharaan);

                AuditLogger::record(
                    $actor,
                    'ubah',
                    'konfigurasi',
                    null,
                    [self::MODE_KEY => $sebelum],
                    [self::MODE_KEY => $sesudah],
                );
            });

            WebManagerNotice::flash(
                $sesudah ? WebManagerNotice::MODE_AKTIF : WebManagerNotice::MODE_NONAKTIF,
            );
        }

        return redirect()->route('admin.maintenance.index');
    }

    /**
     * The ten newest backup runs, newest first.
     *
     * @return Collection<int, AuditLog>
     */
    private function backupRows(): Collection
    {
        return AuditLog::query()
            ->where('action', 'backup')
            ->orderByDesc('timestamp')
            ->orderByDesc('id')
            ->limit(self::HISTORY_LIMIT)
            ->get();
    }

    /**
     * The newest successful backup, or null when there is none.
     */
    private function lastSuccessfulBackup(): ?AuditLog
    {
        return AuditLog::query()
            ->where('action', 'backup')
            ->where('after_value->status', 'berhasil')
            ->orderByDesc('timestamp')
            ->orderByDesc('id')
            ->first();
    }
}
