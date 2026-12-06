<?php

namespace App\Enums;

/**
 * The vendor's own two-state status of concept/09-data-model.md:33 and
 * concept/06-vendor-management.md:12.
 *
 * The cases double as the stored values, so the database enum, the chip's
 * text and the specification's Indonesian words agree without a translation
 * table. This is not the relation's three-state vocabulary — that one is
 * EventVendorStatus, a different fact about a different table, even though
 * both columns are named `status_vendor`.
 */
enum VendorStatus: string
{
    case Aktif = 'Aktif';
    case Nonaktif = 'Nonaktif';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * The stored value is already the specification's word, and the English
     * companion lets an English UI render the same chip.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Aktif => ['id' => 'Aktif', 'en' => 'Active'],
            self::Nonaktif => ['id' => 'Nonaktif', 'en' => 'Inactive'],
        };
    }

    /**
     * The chip's tone token, or null when the status carries no tone.
     *
     * concept/11-ui-visual-direction.md:263-265 makes the tone a product rule:
     * a deactivated vendor is a refusal, so it reads rust, and an active one
     * reads forest. The token is a class name from the locked palette, and the
     * chip always carries its text — colour is never the only signal.
     */
    public function tone(): ?string
    {
        return match ($this) {
            self::Aktif => 'text-forest',
            self::Nonaktif => 'text-rust',
        };
    }
}
