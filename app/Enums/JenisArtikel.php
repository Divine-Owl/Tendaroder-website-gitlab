<?php

namespace App\Enums;

/**
 * The three article types (concept/09-data-model.md:112,
 * concept/12-seo-content.md:67-84). Only an article row carries one.
 */
enum JenisArtikel: string
{
    case StudiKasus = 'studi_kasus';

    case Panduan = 'panduan';

    case Promo = 'promo';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::StudiKasus => ['id' => 'Studi Kasus', 'en' => 'Case Study'],
            self::Panduan => ['id' => 'Panduan', 'en' => 'Guide'],
            self::Promo => ['id' => 'Promo', 'en' => 'Promo'],
        };
    }
}
