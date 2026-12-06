<?php

namespace App\Support;

use App\Enums\SettingGroup;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The 301 redirect map (concept/12-seo-content.md:146-148).
 *
 * Every old URL of the WordPress site that still has traffic answers a
 * permanent redirect to the nearest new page. The map is a JSON object of
 * `{old path: new path}` stored in `site_settings` under `seo.redirects`, and
 * the file is its import/export format (ruling R10).
 *
 * Both sides of an entry are site-relative paths, never route names
 * (ruling R11): the old site's URLs point at pages that do not exist yet,
 * and a route rename must not break the map.
 */
class RedirectMap
{
    /**
     * The one cache key the map is kept under.
     */
    public const CACHE_KEY = 'seo.redirects';

    /**
     * The map holds this many entries at most.
     */
    public const MAX_ENTRIES = 2000;

    /**
     * The internal prefixes a source may never begin with.
     *
     * The application's own paths are not the old site's traffic: a redirect
     * out of `/admin` would take the platform's own screens away, and a
     * redirect out of `/storage` would break the media files.
     *
     * @var list<string>
     */
    public const RESERVED_PREFIXES = [
        '/admin',
        '/owner',
        '/manager',
        '/dashboard',
        '/events',
        '/vendors',
        '/budgeting',
        '/reports',
        '/client',
        '/storage',
        '/build',
        '/up',
    ];

    /**
     * The whole map, read from the cache.
     *
     * The middleware reads the map on every request, so the read is cached
     * forever and the write path clears the key.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, static fn (): array => self::stored());
    }

    /**
     * The whole map, read from the settings row and never from the cache.
     *
     * A write must see what the database holds: the cache is cleared after
     * the commit, so inside a transaction it still holds the previous map.
     *
     * @return array<string, string>
     */
    public static function stored(): array
    {
        $stored = SiteSetting::get('seo.redirects', []);

        if (! is_array($stored)) {
            return [];
        }

        $map = [];

        foreach ($stored as $dari => $ke) {
            $map[(string) $dari] = (string) $ke;
        }

        return $map;
    }

    /**
     * The target of a path, or null when the path is not mapped.
     *
     * The path is normalised first — a leading slash, no trailing slash
     * except at the root, no query string — so `/lama`, `/lama/` and
     * `/lama?utm=1` are one path.
     *
     * The target is the map's **final** target: a target that is itself a
     * source is followed, so the visitor arrives in one hop and never in a
     * chain. A map that loops answers nothing at all.
     */
    public static function find(string $path): ?string
    {
        $key = self::normalise($path);

        if ($key === '' || $key === '/') {
            return null;
        }

        $map = self::all();

        if (! array_key_exists($key, $map)) {
            return null;
        }

        $target = (string) $map[$key];
        $seen = [$key => true];

        while (true) {
            $next = self::normalise($target);

            if (! array_key_exists($next, $map)) {
                return $target;
            }

            if (isset($seen[$next])) {
                // The map sends the visitor in circles: no redirect is
                // better than a redirect that never ends.
                return null;
            }

            $seen[$next] = true;
            $target = (string) $map[$next];
        }
    }

    /**
     * Add one entry to the map.
     */
    public static function put(string $dari, string $ke): void
    {
        $map = self::stored();
        $map[self::normalise($dari)] = $ke;

        self::write($map);
    }

    /**
     * Remove one entry from the map.
     */
    public static function forget(string $dari): void
    {
        $map = self::stored();
        unset($map[self::normalise($dari)]);

        self::write($map);
    }

    /**
     * Replace the whole map — the import's write.
     *
     * @param  array<string, string>  $peta
     */
    public static function replaceAll(array $peta): void
    {
        self::write($peta);
    }

    /**
     * Clear the cached map.
     */
    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * How many entries the map holds.
     */
    public static function count(): int
    {
        return count(self::stored());
    }

    /**
     * The canonical shape of a path.
     *
     * A leading slash, no trailing slash except at the root, and neither a
     * query string nor a fragment — the old site's URL and the request that
     * arrives for it are the same path.
     */
    public static function normalise(string $path): string
    {
        $path = trim($path);
        $path = (string) preg_split('/[?#]/', $path, 2)[0];

        if ($path === '') {
            return '';
        }

        if (! str_starts_with($path, '/')) {
            $path = '/'.$path;
        }

        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        return $path === '' ? '/' : $path;
    }

    /**
     * Whether a path belongs to the application itself.
     *
     * The check is a prefix check, so it fails closed: a path that merely
     * starts with a reserved word is refused as well.
     */
    public static function isReserved(string $path): bool
    {
        $path = self::normalise($path);

        foreach (self::RESERVED_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Store the map and clear its cache.
     *
     * The cache is cleared **after** the commit, never before: a cache
     * cleared inside a transaction could let a request that arrives between
     * the write and the commit store the previous map again, and that stale
     * map would then live until the next write. Inside a transaction the
     * caller flushes once the transaction is committed.
     *
     * @param  array<string, string>  $map
     */
    private static function write(array $map): void
    {
        SiteSetting::put('seo.redirects', $map, SettingGroup::Seo);

        if (DB::transactionLevel() === 0) {
            self::flush();
        }
    }
}
