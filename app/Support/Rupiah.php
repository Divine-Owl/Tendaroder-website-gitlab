<?php

namespace App\Support;

/**
 * A whole-rupiah amount in the specification's own format.
 *
 * `Rp` with dots as the thousands separator — the convention the worked
 * example uses (`Rp10.000.000`, concept/07-budgeting.md:100-112). The one home
 * of the format, so the register, the event's tab and the report cannot render
 * the same amount two ways.
 *
 * Money may be negative here — a negative `sisa` is the register's honest
 * bookkeeping when a budget line is overspent — so the format never throws on
 * a negative figure; it renders it (`Rp-1.500.000`). The reports' own
 * `Reports\Data\Rupiah` carries the minus before the `Rp` for the variance
 * column; this home keeps the plain whole-rupiah shape.
 */
final class Rupiah
{
    /**
     * The amount in the house format — `Rp10.000.000`.
     */
    public static function format(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }

    /**
     * The amount, or a dash when there is none.
     *
     * The named call for the places where the figure is optional, so the view
     * reads an intention rather than a null check.
     */
    public static function formatOrDash(?int $amount = null): string
    {
        return $amount === null ? '—' : self::format($amount);
    }
}
