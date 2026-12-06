<?php

namespace App\Enums;

/**
 * The vendor relation's three-state status of concept/09-data-model.md:54 and
 * concept/06-vendor-management.md:46-47.
 *
 * The cases double as the stored values, so the database enum, the chip's text
 * and the specification's Indonesian words agree without a translation table.
 * This is not the vendor's own two-state vocabulary — that one is VendorStatus,
 * a different fact about a different table, even though both columns are named
 * `status_vendor`.
 */
enum EventVendorStatus: string
{
    case MenungguPersetujuan = 'Menunggu Persetujuan';
    case Disetujui = 'Disetujui';
    case Ditolak = 'Ditolak';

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
            self::MenungguPersetujuan => ['id' => 'Menunggu Persetujuan', 'en' => 'Pending approval'],
            self::Disetujui => ['id' => 'Disetujui', 'en' => 'Approved'],
            self::Ditolak => ['id' => 'Ditolak', 'en' => 'Rejected'],
        };
    }

    /**
     * The chip's tone token, or null when the status carries no tone.
     *
     * concept/11-ui-visual-direction.md:263-265: approved is forest, rejected
     * is rust, and a pending relation is still open so it carries no colour.
     * The token is a class name from the locked palette, and the chip always
     * carries its text — colour is never the only signal.
     */
    public function tone(): ?string
    {
        return match ($this) {
            self::Disetujui => 'text-forest',
            self::Ditolak => 'text-rust',
            self::MenungguPersetujuan => null,
        };
    }

    /**
     * Whether the relation awaits a decision — the only state the Owner's
     * approve and reject routes may act on (the master plan's ruling).
     */
    public function isPending(): bool
    {
        return $this === self::MenungguPersetujuan;
    }
}
