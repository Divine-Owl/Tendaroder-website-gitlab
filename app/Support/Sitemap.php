<?php

namespace App\Support;

use App\Enums\KontenStatus;
use App\Models\KontenSitus;

/**
 * The sitemap (concept/12-seo-content.md:101).
 *
 * The sitemap holds the static pages and the **approved** content rows
 * (ruling R12): the static list is a constant, because the public pages
 * Phase 5 builds are paths and not route names — a `route()` on a name that
 * is not registered would break the sitemap.
 *
 * `/booking` is not on the list: it needs a session and must never be
 * indexed.
 */
class Sitemap
{
    /**
     * The static pages the sitemap lists.
     *
     * The nine public pages of the specification, minus `/booking`.
     *
     * @var list<string>
     */
    public const STATIC_PATHS = [
        '/',
        '/catalogue',
        '/kalkulator',
        '/gallery',
        '/about',
        '/promotions',
        '/testimonials',
        '/contact',
        '/areas',
        '/blog',
    ];

    /**
     * Every entry of the sitemap: the static pages first, then the approved
     * content.
     *
     * @return list<array{loc: string, lastmod: ?string}>
     */
    public static function entries(): array
    {
        $entries = [];

        foreach (self::STATIC_PATHS as $path) {
            $entries[] = [
                'loc' => url($path),
                'lastmod' => null,
            ];
        }

        $konten = KontenSitus::query()
            ->where('status', KontenStatus::Disetujui->value)
            ->orderBy('id')
            ->get();

        foreach ($konten as $row) {
            $entries[] = [
                'loc' => url($row->url()),
                'lastmod' => $row->updated_at?->toAtomString(),
            ];
        }

        return $entries;
    }
}
