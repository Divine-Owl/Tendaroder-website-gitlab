<?php

namespace App\Http\Controllers\WebManager;

use App\Audit\AuditLogger;
use App\Enums\KontenStatus;
use App\Enums\Module;
use App\Enums\SettingGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\WebManager\ImportRedirectsRequest;
use App\Http\Requests\WebManager\StoreRedirectRequest;
use App\Http\Requests\WebManager\UpdateRedirectRequest;
use App\Http\Requests\WebManager\UpdateRobotsRequest;
use App\Models\KontenSitus;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\RedirectMap;
use App\Support\Sitemap;
use App\Support\WebManagerNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The technical SEO screens (concept/pages/web-manager.md:139-140).
 *
 * The Web Manager owns `robots.txt`, the sitemap and the 301 redirect map
 * of the old site. Every action asks for the platform role and for the
 * content module's ability: the platform boundary is the role, and the
 * module gate is the ability (ruling R23).
 *
 * The map and its audit row commit together, and the cache is cleared after
 * the commit: a change that was never audited is exactly what the audit log
 * exists to prevent.
 */
class SeoController extends Controller
{
    /**
     * The map's page size.
     */
    private const PER_PAGE = 25;

    /**
     * The SEO screen: the robots text, the sitemap and the map.
     */
    public function index(): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('read-module', Module::Content);

        return view('web-manager.seo.index', [
            // The stored text without the `Sitemap:` line: that line is
            // appended at render time, never stored.
            'robots' => $this->robotsText(),
            'sitemapCount' => count(Sitemap::entries()),
            'kontenCount' => KontenSitus::query()
                ->where('status', KontenStatus::Disetujui->value)
                ->count(),
            'mapCount' => RedirectMap::count(),
            // The two requests that answer on this screen: the robots text
            // and the imported file. Each carries its own English companion,
            // and the fields never share a name.
            'english' => [
                ...UpdateRobotsRequest::englishMessages(session(UpdateRobotsRequest::FAILURE_KEYS, [])),
                ...ImportRedirectsRequest::englishMessages(session(ImportRedirectsRequest::FAILURE_KEYS, [])),
            ],
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * Store the robots text.
     *
     * The text and its audit row commit together, and a save that changed
     * nothing writes no row at all.
     */
    public function updateRobots(UpdateRobotsRequest $request): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();
        $old = (string) SiteSetting::get('seo.robots', '');
        $text = $this->withoutSitemapLine((string) $request->input('robots'));

        DB::transaction(function () use ($actor, $old, $text): void {
            SiteSetting::put('seo.robots', $text, SettingGroup::Seo);

            if ($old !== $text) {
                AuditLogger::record($actor, 'ubah', 'konfigurasi', null, [
                    'seo.robots' => $old,
                ], [
                    'seo.robots' => $text,
                ]);
            }
        });

        WebManagerNotice::flash(WebManagerNotice::ROBOTS_TERSIMPAN);

        return redirect()->route('admin.seo.index');
    }

    /**
     * The redirect map: the entries, the search and the pagination.
     */
    public function redirects(Request $request): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('read-module', Module::Content);

        $cari = $this->searchTerm($request);
        $map = RedirectMap::all();

        ksort($map);

        if ($cari !== null) {
            $needle = Str::lower($cari);

            $map = array_filter(
                $map,
                fn (string $ke, string $dari): bool => Str::contains(Str::lower($dari), $needle)
                    || Str::contains(Str::lower($ke), $needle),
                ARRAY_FILTER_USE_BOTH,
            );
        }

        $total = count($map);
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) $request->query('page', 1)), $lastPage);

        return view('web-manager.seo.redirects.index', [
            'entries' => array_slice($map, ($page - 1) * self::PER_PAGE, self::PER_PAGE, true),
            'total' => $total,
            'page' => $page,
            'lastPage' => $lastPage,
            'perPage' => self::PER_PAGE,
            'cari' => $cari,
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * The create form.
     */
    public function createRedirect(): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return view('web-manager.seo.redirects.form', [
            'mode' => 'create',
            'dari' => '',
            'ke' => '',
            'english' => StoreRedirectRequest::englishMessages(session(StoreRedirectRequest::FAILURE_KEYS, [])),
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * The edit form: the entry the query string names.
     *
     * An entry that is not in the map is not a resource of this screen: the
     * screen answers 404.
     */
    public function editRedirect(Request $request): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $dari = RedirectMap::normalise((string) $request->query('dari', ''));
        $map = RedirectMap::stored();

        if ($dari === '' || ! array_key_exists($dari, $map)) {
            abort(404);
        }

        return view('web-manager.seo.redirects.form', [
            'mode' => 'edit',
            'dari' => $dari,
            'ke' => $map[$dari],
            'english' => UpdateRedirectRequest::englishMessages(session(UpdateRedirectRequest::FAILURE_KEYS, [])),
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * Add one entry to the map.
     */
    public function storeRedirect(StoreRedirectRequest $request): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();
        $dari = RedirectMap::normalise((string) $request->input('dari'));
        $ke = (string) $request->input('ke');
        $before = RedirectMap::stored();

        DB::transaction(function () use ($actor, $dari, $ke, $before): void {
            RedirectMap::put($dari, $ke);

            AuditLogger::record($actor, 'ubah', 'konfigurasi', null, [
                'jumlah' => count($before),
            ], [
                'jumlah' => count($before) + 1,
                'dari' => $dari,
                'ke' => $ke,
            ]);
        });

        RedirectMap::flush();

        WebManagerNotice::flash(WebManagerNotice::REDIRECT_TERSIMPAN);

        return redirect()->route('admin.seo.redirects.index');
    }

    /**
     * Change one entry of the map.
     *
     * The source of an entry may change: the map is a set of keys, so the
     * old key is removed and the new one written in the same transaction.
     */
    public function updateRedirect(UpdateRedirectRequest $request): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();
        $dariLama = RedirectMap::normalise((string) $request->input('dari_lama'));
        $dari = RedirectMap::normalise((string) $request->input('dari'));
        $ke = (string) $request->input('ke');
        $before = RedirectMap::stored();

        DB::transaction(function () use ($actor, $dariLama, $dari, $ke, $before): void {
            if ($dariLama !== $dari) {
                RedirectMap::forget($dariLama);
            }

            RedirectMap::put($dari, $ke);

            AuditLogger::record($actor, 'ubah', 'konfigurasi', null, [
                'jumlah' => count($before),
                'dari' => $dariLama,
                'ke' => $before[$dariLama] ?? '',
            ], [
                'jumlah' => count($before),
                'dari' => $dari,
                'ke' => $ke,
            ]);
        });

        RedirectMap::flush();

        WebManagerNotice::flash(WebManagerNotice::REDIRECT_TERSIMPAN);

        return redirect()->route('admin.seo.redirects.index');
    }

    /**
     * Remove one entry from the map.
     *
     * An entry that is not in the map answers 404: the delete is a request
     * for one resource of this screen, not a name to write.
     */
    public function destroyRedirect(Request $request): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $dari = RedirectMap::normalise((string) $request->input('dari', ''));
        $before = RedirectMap::stored();

        if ($dari === '' || ! array_key_exists($dari, $before)) {
            abort(404);
        }

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $dari, $before): void {
            RedirectMap::forget($dari);

            AuditLogger::record($actor, 'ubah', 'konfigurasi', null, [
                'jumlah' => count($before),
                'dari' => $dari,
                'ke' => $before[$dari],
            ], [
                'jumlah' => count($before) - 1,
            ]);
        });

        RedirectMap::flush();

        WebManagerNotice::flash(WebManagerNotice::REDIRECT_DIHAPUS);

        return redirect()->route('admin.seo.redirects.index');
    }

    /**
     * Import the map of the old site.
     *
     * The import is all or nothing: one bad row refuses the whole file and
     * the map does not change at all. A map that is half imported is worse
     * than a map that was not imported.
     */
    public function importRedirects(ImportRedirectsRequest $request): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $file = $request->file('berkas');
        $rows = $this->parseFile($file);

        if ($rows === null) {
            return $this->refuseImport(
                'Berkas peta pengalihan tidak dapat dibaca.',
                'The redirect map file cannot be read.',
            );
        }

        if (count($rows) > RedirectMap::MAX_ENTRIES) {
            return $this->refuseImport(
                'Berkas memuat lebih dari '.RedirectMap::MAX_ENTRIES.' baris.',
                'The file holds more than '.RedirectMap::MAX_ENTRIES.' rows.',
            );
        }

        $peta = [];

        foreach ($rows as $row) {
            $problem = $this->problemWith($row['dari'], $row['ke']);

            if ($problem !== null) {
                return $this->refuseImport($problem['id'], $problem['en'], $row['baris']);
            }

            // The file wins on a conflict: the old site's map is the newer
            // word about its own traffic.
            $peta[RedirectMap::normalise($row['dari'])] = $row['ke'];
        }

        $current = RedirectMap::stored();
        $ditimpa = count(array_intersect_key($peta, $current));
        $merged = array_merge($current, $peta);

        if (count($merged) > RedirectMap::MAX_ENTRIES) {
            return $this->refuseImport(
                'Peta pengalihan maksimal '.RedirectMap::MAX_ENTRIES.' entri.',
                'The redirect map may hold '.RedirectMap::MAX_ENTRIES.' entries at most.',
            );
        }

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $merged, $peta, $ditimpa): void {
            RedirectMap::replaceAll($merged);

            AuditLogger::record($actor, 'impor', 'konfigurasi', null, null, [
                'jumlah_berkas' => count($peta),
                'jumlah_peta' => count($merged),
                'ditimpa' => $ditimpa,
            ]);
        });

        RedirectMap::flush();

        WebManagerNotice::flash(WebManagerNotice::REDIRECT_DIIMPOR);

        return redirect()->route('admin.seo.index');
    }

    /**
     * Export the map of the old site.
     */
    public function exportRedirects(): Response
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('read-module', Module::Content);

        $map = RedirectMap::stored();
        ksort($map);

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $map): void {
            AuditLogger::record($actor, 'ekspor', 'konfigurasi', null, null, [
                'jumlah' => count($map),
            ]);
        });

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ['dari', 'ke']);

        foreach ($map as $dari => $ke) {
            fputcsv($handle, [$dari, $ke]);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="peta-pengalihan-'.now()->format('Y-m-d').'.csv"',
        ]);
    }

    /**
     * The stored robots text, without the `Sitemap:` line.
     */
    private function robotsText(): string
    {
        return $this->withoutSitemapLine((string) SiteSetting::get('seo.robots', ''));
    }

    /**
     * The text without its `Sitemap:` line.
     *
     * The line is appended at render time, so a stored one could only name
     * a stale host.
     */
    private function withoutSitemapLine(string $text): string
    {
        $lines = preg_split('/\R/', $text) ?: [];
        $kept = [];

        foreach ($lines as $line) {
            if (preg_match('/^\s*Sitemap\s*:/i', $line) === 1) {
                continue;
            }

            $kept[] = $line;
        }

        return rtrim(implode("\n", $kept), "\n");
    }

    /**
     * The search term, or null when the list is not searched.
     */
    private function searchTerm(Request $request): ?string
    {
        $cari = $request->query('cari');

        if (! is_string($cari)) {
            return null;
        }

        $cari = trim($cari);

        return $cari === '' ? null : $cari;
    }

    /**
     * The rows of the imported file, or null when the file cannot be read.
     *
     * @return list<array{baris: int, dari: string, ke: string}>|null
     */
    private function parseFile(UploadedFile $file): ?array
    {
        $contents = (string) file_get_contents($file->getRealPath());
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'json') {
            return $this->parseJson($contents);
        }

        return $this->parseCsv($contents);
    }

    /**
     * The rows of a JSON file: an object of `{old path: new path}`.
     *
     * @return list<array{baris: int, dari: string, ke: string}>|null
     */
    private function parseJson(string $contents): ?array
    {
        $decoded = json_decode($contents, true);

        if (! is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        // A JSON list is not a map: the file must name a source per entry.
        if (array_is_list($decoded)) {
            return null;
        }

        $rows = [];
        $baris = 0;

        foreach ($decoded as $dari => $ke) {
            $baris++;
            $rows[] = [
                'baris' => $baris,
                'dari' => (string) $dari,
                'ke' => (string) $ke,
            ];
        }

        return $rows;
    }

    /**
     * The rows of a CSV file: two columns, with an optional header.
     *
     * @return list<array{baris: int, dari: string, ke: string}>|null
     */
    private function parseCsv(string $contents): ?array
    {
        $rows = [];
        $baris = 0;

        foreach (preg_split('/\R/', $contents) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }

            $baris++;
            $cells = str_getcsv($line);

            $dari = trim((string) ($cells[0] ?? ''));
            $ke = trim((string) ($cells[1] ?? ''));

            // The header names the two columns and is not an entry.
            if ($baris === 1 && in_array(strtolower($dari), ['dari', 'from', 'old', 'lama'], true)) {
                $baris--;

                continue;
            }

            $rows[] = [
                'baris' => $baris,
                'dari' => $dari,
                'ke' => $ke,
            ];
        }

        return $rows;
    }

    /**
     * What is wrong with one row, in both languages, or null when it is
     * fine.
     *
     * @return array{id: string, en: string}|null
     */
    private function problemWith(string $dari, string $ke): ?array
    {
        if ($dari === '' || $ke === '') {
            return [
                'id' => 'kedua kolom wajib diisi',
                'en' => 'both columns are required',
            ];
        }

        if (! str_starts_with($dari, '/') || ! str_starts_with($ke, '/')) {
            return [
                'id' => 'path harus diawali /',
                'en' => 'the path must begin with /',
            ];
        }

        if (strlen($dari) > 2048 || strlen($ke) > 2048) {
            return [
                'id' => 'path maksimal 2048 karakter',
                'en' => 'a path may be at most 2048 characters',
            ];
        }

        if (RedirectMap::isReserved($dari)) {
            return [
                'id' => 'path lama tidak boleh diawali path internal situs',
                'en' => 'the old path may not begin with one of the site’s own internal paths',
            ];
        }

        if (RedirectMap::normalise($dari) === RedirectMap::normalise($ke)) {
            return [
                'id' => 'path baru harus berbeda dari path lama',
                'en' => 'the new path must differ from the old path',
            ];
        }

        return null;
    }

    /**
     * Refuse the whole file: the map does not change, and the screen says
     * why.
     */
    private function refuseImport(string $id, string $en, ?int $baris = null): RedirectResponse
    {
        WebManagerNotice::flash(WebManagerNotice::IMPOR_GAGAL);

        $messages = $baris === null
            ? [$id, $en]
            : ["Baris {$baris}: {$id}.", "Row {$baris}: {$en}."];

        return redirect()->route('admin.seo.index')->withErrors(['berkas' => $messages]);
    }
}
