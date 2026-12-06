<?php

namespace App\Enums;

/**
 * The budget approval vocabulary of concept/07-budgeting.md and
 * concept/09-data-model.md.
 *
 * The cases double as the stored values, so the database enum and every
 * reader of it share one definition instead of three copies of the words.
 */
enum BudgetEventStatus: string
{
    case MenungguPersetujuan = 'Menunggu Persetujuan';
    case Disetujui = 'Disetujui';
    case Ditolak = 'Ditolak';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * The stored value is already the specification's Indonesian word, and the
     * English companion lets an English UI render the same chip.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::MenungguPersetujuan => ['id' => 'Menunggu Persetujuan', 'en' => 'Pending approval'],
            self::Disetujui => ['id' => 'Disetujui', 'en' => 'Approved'],
            self::Ditolak => ['id' => 'Ditolak', 'en' => 'Rejected'],
        };
    }

    /**
     * The chip's tone token, or null when the status carries no tone.
     *
     * The visual direction makes the tone a product rule (approved is
     * forest, rejected is rust), so the chip's colour lives here rather than
     * in each screen that renders a status. The token is a class name from
     * the locked palette, never an arbitrary colour.
     */
    public function tone(): ?string
    {
        return match ($this) {
            self::Disetujui => 'text-forest',
            self::Ditolak => 'text-rust',
            self::MenungguPersetujuan => null,
        };
    }
}
