<?php

namespace App\Support;

use App\Enums\KontenStatus;
use App\Models\KontenSitus;
use App\Models\Media;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Three integrity checks for the maintenance screen
 * (concept/pages/web-manager.md:154).
 *
 * Each method returns a count and up to 10 rows. The results are displayed
 * on the maintenance screen without linking to a mutation — the Web Manager
 * follows the row's own screen to fix the issue.
 *
 * All checks are read-only and carry no audit row.
 */
class IntegrityChecker
{
    /**
     * Media rows whose alt_text is null or empty.
     *
     * @return array{jumlah: int, baris: Collection<int, Media>}
     */
    public static function mediaTanpaAlt(int $limit = 10): array
    {
        $query = Media::query()
            ->where(function ($q): void {
                $q->whereNull('alt_text')
                    ->orWhere('alt_text', '');
            })
            ->orderByDesc('created_at');

        $jumlah = $query->count();
        $baris = $query->limit($limit)->get();

        return ['jumlah' => $jumlah, 'baris' => $baris];
    }

    /**
     * Content URLs in the body text that point to an invalid internal path.
     *
     * A link is broken when its target is:
     * - an unknown path (not a route, not a static path, not in redirects,
     *   not a known content URL, not a storage path)
     * - a content URL whose row is missing or not approved
     *
     * @return array{jumlah: int, baris: list<array{konten_id: int, judul: string, tautan: string, sebab: string}>}
     */
    public static function tautanRusak(int $limit = 10): array
    {
        // Every content row is read once: the published slugs come out of the
        // same collection, and a body with a hundred links must not fan out
        // into a hundred queries.
        $konten = KontenSitus::query()->get();

        // The published slug pairs: only an approved row publishes a URL.
        $publishedSlugs = $konten
            ->filter(fn (KontenSitus $k): bool => $k->status === KontenStatus::Disetujui)
            ->map(fn (KontenSitus $k): string => $k->url())
            ->flip()
            ->toArray();

        // The redirects and the static paths: both are small maps, both are
        // read once.
        $redirects = SiteSetting::get('seo.redirects', []);
        $staticPaths = array_flip(Sitemap::STATIC_PATHS);

        $baris = [];
        $jumlah = 0;
        $seen = [];

        foreach ($konten as $row) {
            $links = array_merge(self::extractLinks($row->isi), self::extractLinks($row->isi_en));

            foreach ($links as $href) {
                $key = "{$row->id}:{$href}";

                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $path = parse_url($href, PHP_URL_PATH) ?? '/';

                if (! str_starts_with($path, '/')) {
                    continue; // External link, ignore.
                }

                $sebab = self::linkValidity($path, $publishedSlugs, $staticPaths, $redirects);

                if ($sebab === null) {
                    continue;
                }

                // The count is every broken link; the rows are the first ten.
                $jumlah++;

                if (count($baris) < $limit) {
                    $baris[] = [
                        'konten_id' => $row->id,
                        'judul' => $row->judul,
                        'tautan' => $href,
                        'sebab' => $sebab,
                    ];
                }
            }
        }

        return ['jumlah' => $jumlah, 'baris' => $baris];
    }

    /**
     * Published content rows missing a translation (blank judul_en or isi_en).
     *
     * @return array{jumlah: int, baris: Collection<int, KontenSitus>}
     */
    public static function tanpaTerjemahan(int $limit = 10): array
    {
        $query = KontenSitus::query()
            ->where('status', KontenStatus::Disetujui->value)
            ->where(function ($q): void {
                $q->whereNull('judul_en')
                    ->orWhere('judul_en', '')
                    ->orWhereNull('isi_en')
                    ->orWhere('isi_en', '');
            })
            ->orderBy('jenis')
            ->orderBy('slug');

        $jumlah = $query->count();
        $baris = $query->limit($limit)->get();

        return ['jumlah' => $jumlah, 'baris' => $baris];
    }

    /**
     * Extract all `href="/..."` values from a given HTML string.
     *
     * This is a regex scan, not an HTML parser — the content is trusted HTML
     * written by the Web Manager.
     *
     * @return list<string>
     */
    private static function extractLinks(?string $html): array
    {
        if ($html === null || $html === '') {
            return [];
        }

        preg_match_all('/href="(\/[^"]+)"/', $html, $matches);

        return $matches[1] ?? [];
    }

    /**
     * Whether an internal path is invalid, and if so, why.
     *
     * @param  array<string, int>  $publishedSlugs
     * @param  array<string, int>  $staticPaths
     * @param  array<string, string>  $redirects
     */
    private static function linkValidity(
        string $path,
        array $publishedSlugs,
        array $staticPaths,
        array $redirects,
    ): ?string {
        // Check if it's a storage path.
        if (str_starts_with($path, '/storage/')) {
            return null; // Valid.
        }

        // Check if it's in the redirect map.
        if (isset($redirects[$path])) {
            return null; // Valid, the old URL still works.
        }

        // Check if it's a static path.
        if (isset($staticPaths[$path])) {
            return null; // Valid.
        }

        // Check if it's a known content URL.
        if (isset($publishedSlugs[$path])) {
            return null; // Valid.
        }

        // Check if it's a content URL whose row is missing or not approved.
        // This comes before the route test: Phase 5's `/blog/{slug}` and
        // `/areas/{slug}` are wildcard routes, so `routeExists()` would call
        // any slug a valid URL and the check would never catch a dead link.
        if (preg_match('#^/(?:areas|blog)/([^/]+)$#', $path, $m)) {
            return 'konten belum terbit';
        }

        // Check if it's a registered route.
        if (self::routeExists($path)) {
            return null; // Valid.
        }

        return 'tidak dikenal';
    }

    /**
     * Whether the given path matches a registered Laravel route.
     *
     * A path that exists under another method is not a page a reader can
     * follow, so it is broken too — and the route collection says so with a
     * different exception than the one an unknown path raises.
     */
    private static function routeExists(string $path): bool
    {
        try {
            Route::getRoutes()->match(Request::create($path, 'GET'));

            return true;
        } catch (NotFoundHttpException|MethodNotAllowedHttpException) {
            return false;
        }
    }
}
