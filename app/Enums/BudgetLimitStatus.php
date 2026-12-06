<?php

namespace App\Enums;

/**
 * The budget limit vocabulary of concept/07-budgeting.md — the derived half
 * of a budget line's status.
 *
 * The cases double as the stored values, as in every other vocabulary of the
 * house, so a reader of the limit status never has to know how it is
 * derived.
 */
enum BudgetLimitStatus: string
{
    case DalamBatas = 'Dalam Batas';
    case Melebihi = 'Melebihi';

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
            self::DalamBatas => ['id' => 'Dalam Batas', 'en' => 'Within limit'],
            self::Melebihi => ['id' => 'Melebihi', 'en' => 'Over limit'],
        };
    }

    /**
     * The chip's tone token.
     *
     * Unlike the approval status, every case carries a tone: a line over its
     * plan is rust and a line within it is forest. The chip always carries
     * its text as well, so the colour is never the only signal.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Melebihi => 'text-rust',
            self::DalamBatas => 'text-forest',
        };
    }
}
