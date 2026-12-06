<?php

namespace App\Enums;

/**
 * The vendor's own answer to an assignment (owner decision 2026-11-09).
 *
 * Vendors are users now, so an assigned vendor answers for itself instead of
 * being notified by WhatsApp or email. This is a third fact about the
 * `event_vendors` row, stored *beside* the staff/owner decision
 * (`EventVendorStatus`) — the vendor's answer never replaces the approval,
 * and the approval never replaces the answer.
 *
 * The cases double as the stored values, so the column, the chip's text and
 * the specification's Indonesian words agree without a translation table.
 */
enum KonfirmasiVendor: string
{
    case Menunggu = 'Menunggu';
    case Tersedia = 'Tersedia';
    case TidakTersedia = 'Tidak Tersedia';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Menunggu => ['id' => 'Menunggu', 'en' => 'Waiting'],
            self::Tersedia => ['id' => 'Tersedia', 'en' => 'Available'],
            self::TidakTersedia => ['id' => 'Tidak Tersedia', 'en' => 'Not available'],
        };
    }

    /**
     * The chip's tone token, or null when the answer carries no tone.
     *
     * concept/11-ui-visual-direction.md:263-265: available is forest, not
     * available is rust, and an unanswered assignment is still open so it
     * carries no colour. The chip always carries its text — colour is never
     * the only signal.
     */
    public function tone(): ?string
    {
        return match ($this) {
            self::Tersedia => 'text-forest',
            self::TidakTersedia => 'text-rust',
            self::Menunggu => null,
        };
    }

    /**
     * Whether the vendor has answered at all.
     */
    public function isAnswered(): bool
    {
        return $this !== self::Menunggu;
    }
}
