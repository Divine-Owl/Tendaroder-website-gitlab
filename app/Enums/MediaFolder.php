<?php

namespace App\Enums;

/**
 * The five folders the Media Library files a row under
 * (concept/pages/web-manager.md:81-82).
 *
 * The cases double as the stored values; the folder is also the second
 * segment of the file's path, `media/{folder}/{ulid}.{ext}`.
 */
enum MediaFolder: string
{
    case Hero = 'hero';

    case Katalog = 'katalog';

    case Galeri = 'galeri';

    case Promo = 'promo';

    case Og = 'og';

    case Tentang = 'tentang';

    case Bantuan = 'bantuan';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Hero => ['id' => 'Hero', 'en' => 'Hero'],
            self::Katalog => ['id' => 'Katalog', 'en' => 'Catalogue'],
            self::Galeri => ['id' => 'Galeri', 'en' => 'Gallery'],
            self::Promo => ['id' => 'Promo', 'en' => 'Promo'],
            self::Og => ['id' => 'OG', 'en' => 'OG'],
            self::Tentang => ['id' => 'Tentang', 'en' => 'About'],
            self::Bantuan => ['id' => 'Bantuan', 'en' => 'Help'],
        };
    }
}
