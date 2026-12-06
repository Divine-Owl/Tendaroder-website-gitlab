<?php

namespace App\Enums;

/**
 * The two shapes a catalogue item takes (owner decision 2026-11-09).
 *
 * A **package** item carries its sizes in `catalog_packages` — a tent's 4×6,
 * 6×8, 10×20 — and the customer picks the size. A **single** item is one thing
 * at one price, ordered a la carte, and carries no package at all.
 *
 * The distinction exists because the business sells both: the same catalogue
 * holds a tent built to order and a sound system rented by the unit.
 */
enum CatalogItemType: string
{
    case Paket = 'paket';

    case Satuan = 'satuan';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Paket => ['id' => 'Paket', 'en' => 'Package'],
            self::Satuan => ['id' => 'Satuan', 'en' => 'Single item'],
        };
    }
}
