<?php

namespace App\Enums;

/**
 * The media kinds of concept/pages/web-manager.md:81 — the `jenis` filter of
 * the Media Library.
 *
 * The cases double as the stored values, so the database enum and every
 * reader of it share one definition instead of three copies of the words.
 * The English name lives in the docblock, the labels in label().
 */
enum MediaKind: string
{
    case Gambar = 'gambar';

    case Video = 'video';

    case Dokumen = 'dokumen';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * The one place the two labels live, so a view keeps no copy of its own.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Gambar => ['id' => 'Gambar', 'en' => 'Image'],
            self::Video => ['id' => 'Video', 'en' => 'Video'],
            self::Dokumen => ['id' => 'Dokumen', 'en' => 'Document'],
        };
    }
}
