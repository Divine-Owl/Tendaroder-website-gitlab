<?php

namespace App\Enums;

/**
 * The order's status (concept/pages/inquiry-management.md:21).
 *
 * The four states the queue filters by: Diajukan, Dikonfirmasi, Ditolak and
 * Selesai. The stored value is the specification's own word, and the chip's
 * tone is a product rule — confirmed is forest, rejected is rust — so it
 * lives here rather than in each screen that renders a status.
 */
enum OrderStatus: string
{
    case Diajukan = 'Diajukan';

    case Dikonfirmasi = 'Dikonfirmasi';

    case Ditolak = 'Ditolak';

    case Selesai = 'Selesai';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Diajukan => ['id' => 'Diajukan', 'en' => 'Submitted'],
            self::Dikonfirmasi => ['id' => 'Dikonfirmasi', 'en' => 'Confirmed'],
            self::Ditolak => ['id' => 'Ditolak', 'en' => 'Rejected'],
            self::Selesai => ['id' => 'Selesai', 'en' => 'Completed'],
        };
    }

    /**
     * The chip's tone token, or null when the status carries no tone.
     *
     * The token is a class name from the locked palette, never an arbitrary
     * colour, and the chip carries its text as well — colour is never the only
     * signal (concept/11-ui-visual-direction.md:74-76).
     */
    public function tone(): ?string
    {
        return match ($this) {
            self::Dikonfirmasi, self::Selesai => 'text-forest',
            self::Ditolak => 'text-rust',
            self::Diajukan => null,
        };
    }
}
