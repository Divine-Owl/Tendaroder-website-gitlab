<?php

namespace App\Enums;

/**
 * The event status vocabulary of concept/05-event-management.md and
 * concept/09-data-model.md.
 *
 * The cases double as the stored values, so the database enum and every
 * reader of it share one definition instead of three copies of the words.
 */
enum EventStatus: string
{
    case Direncanakan = 'Direncanakan';
    case DalamPersiapan = 'Dalam Persiapan';
    case Berlangsung = 'Berlangsung';
    case Selesai = 'Selesai';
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
            self::Direncanakan => ['id' => 'Direncanakan', 'en' => 'Planned'],
            self::DalamPersiapan => ['id' => 'Dalam Persiapan', 'en' => 'In preparation'],
            self::Berlangsung => ['id' => 'Berlangsung', 'en' => 'Ongoing'],
            self::Selesai => ['id' => 'Selesai', 'en' => 'Completed'],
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
            self::Ditolak => 'text-rust',
            self::Selesai => 'text-forest',
            self::Direncanakan, self::DalamPersiapan, self::Berlangsung => null,
        };
    }

    /**
     * The states this one may move to.
     *
     * This is the single home of the workflow rule: the form offers only these
     * states, and the server refuses anything else, so the order lives in one
     * place rather than in each caller. Selesai and Ditolak are terminal.
     *
     * @return list<self>
     */
    public function nextStates(): array
    {
        return match ($this) {
            self::Direncanakan => [self::DalamPersiapan, self::Ditolak],
            self::DalamPersiapan => [self::Berlangsung, self::Ditolak],
            self::Berlangsung => [self::Selesai],
            self::Selesai, self::Ditolak => [],
        };
    }
}
