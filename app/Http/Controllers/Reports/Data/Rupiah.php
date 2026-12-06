<?php

namespace App\Http\Controllers\Reports\Data;

use App\Support\Rupiah as SharedRupiah;

/**
 * The reports' money rendering.
 *
 * The digits come from `App\Support\Rupiah` — Phase 4's, the one home of the
 * format for the whole project — and this class only adds what the reports
 * need on top of it: the sign of a variance figure, and a minus that stands
 * in front of the `Rp` rather than inside it. There is no second formatter
 * here, only the two shapes the report screens read.
 */
final class Rupiah
{
    /**
     * A whole-rupiah amount in the specification's own format.
     *
     * `Rp10.000.000`; a negative amount carries its minus in front of the
     * `Rp` (`-Rp1.500.000`), because `Rp-1.500.000` reads as a currency
     * mistake rather than as a negative amount.
     */
    public static function format(int $amount): string
    {
        if ($amount < 0) {
            return '-'.SharedRupiah::format(-$amount);
        }

        return SharedRupiah::format($amount);
    }

    /**
     * The signed form the variance column reads.
     *
     * `+Rp1.500.000`, `-Rp1.500.000`, and a bare `0` for no change — the
     * sign is ASCII, so the same string can go into the CSV unchanged.
     */
    public static function signed(int $amount): string
    {
        if ($amount === 0) {
            return '0';
        }

        return ($amount > 0 ? '+' : '-').self::format(abs($amount));
    }
}
