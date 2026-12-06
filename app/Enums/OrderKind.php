<?php

namespace App\Enums;

/**
 * The order's kind (concept/pages/inquiry-management.md:22).
 *
 * A booking and a consultation are one queue's two kinds, not two tables: the
 * consultation's three fields are nullable columns used by that kind only
 * (concept/pages/consultation.md:17-25).
 */
enum OrderKind: string
{
    case Pemesanan = 'pemesanan';

    case Konsultasi = 'konsultasi';

    /**
     * The label pair the queue's kind filter shows: Indonesian first,
     * English second.
     *
     * The stored value is the filter's key, so the label is its own word.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Pemesanan => ['id' => 'Pemesanan', 'en' => 'Booking'],
            self::Konsultasi => ['id' => 'Konsultasi', 'en' => 'Consultation'],
        };
    }
}
