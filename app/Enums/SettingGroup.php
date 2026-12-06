<?php

namespace App\Enums;

/**
 * The seven groups the configuration screen is divided into
 * (concept/pages/web-manager.md:130-149).
 *
 * The cases double as the stored values, so a settings row carries the group
 * the screen renders it under.
 */
enum SettingGroup: string
{
    case Identitas = 'identitas';

    case Kontak = 'kontak';

    case Navigasi = 'navigasi';

    case Bahasa = 'bahasa';

    case Seo = 'seo';

    case Tampilan = 'tampilan';

    case Pemeliharaan = 'pemeliharaan';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Identitas => ['id' => 'Identitas', 'en' => 'Identity'],
            self::Kontak => ['id' => 'Kontak', 'en' => 'Contact'],
            self::Navigasi => ['id' => 'Navigasi', 'en' => 'Navigation'],
            self::Bahasa => ['id' => 'Bahasa', 'en' => 'Language'],
            self::Seo => ['id' => 'SEO', 'en' => 'SEO'],
            self::Tampilan => ['id' => 'Tampilan', 'en' => 'Appearance'],
            self::Pemeliharaan => ['id' => 'Pemeliharaan', 'en' => 'Maintenance'],
        };
    }
}
