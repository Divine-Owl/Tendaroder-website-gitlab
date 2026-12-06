<?php

namespace App\Enums;

/**
 * The two kinds of stored site content (concept/09-data-model.md:108): a
 * service-area page or a blog article.
 *
 * The cases double as the stored values, and the kind chooses the URL's
 * first segment — `/areas/{slug}` or `/blog/{slug}`.
 */
enum KontenJenis: string
{
    case Area = 'area';

    case Artikel = 'artikel';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Area => ['id' => 'Area Layanan', 'en' => 'Service Area'],
            self::Artikel => ['id' => 'Artikel', 'en' => 'Article'],
        };
    }
}
