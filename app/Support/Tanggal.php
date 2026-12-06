<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * The Indonesian date format the public pages read (Task 30).
 *
 * The specification's own example is `5 Juni 2026` and the time is written
 * `5 Juni 2026, 14.30`. The month names are the Indonesian ones, so the
 * gallery plate, the promotion period and the article date all read the same
 * way — and no view formats a date by hand.
 *
 * Phase 2's private `EventController::monthLabels()` is a duplicate of this
 * map and is deliberately left alone: the internal register keeps its own
 * wording, and this helper is the public register's one home.
 */
final class Tanggal
{
    /**
     * The twelve Indonesian month names, keyed by the month number.
     *
     * The key is the number Carbon reports (`month` is 1 for Januari), so a
     * caller never has to subtract one to look a month up.
     *
     * @return array<int, string>
     */
    public static function bulan(): array
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }

    /**
     * The long date — `5 Juni 2026`.
     *
     * A missing date is a dash, never an empty cell: a gallery album without
     * a date still has to show something honest.
     */
    public static function panjang(CarbonInterface|string|null $tanggal): string
    {
        $carbon = self::karbon($tanggal);

        if ($carbon === null) {
            return '—';
        }

        return $carbon->day.' '.self::bulan()[(int) $carbon->month].' '.$carbon->year;
    }

    /**
     * The long date with its time — `5 Juni 2026, 14.30`.
     */
    public static function panjangWaktu(CarbonInterface|string|null $tanggal): string
    {
        $carbon = self::karbon($tanggal);

        if ($carbon === null) {
            return '—';
        }

        return self::panjang($carbon).', '.$carbon->format('H.i');
    }

    /**
     * The long date, or a dash when there is none.
     *
     * The named call for the places where the date is optional — the
     * promotion period, an article without a case study — so the view reads
     * an intention rather than a null check.
     */
    public static function formatOrDash(CarbonInterface|string|null $tanggal = null): string
    {
        return self::panjang($tanggal);
    }

    /**
     * The date as a Carbon instance, or null when there is none.
     *
     * A string is parsed here and nowhere else, so every caller reads the
     * same date out of the same column.
     */
    private static function karbon(CarbonInterface|string|null $tanggal): ?CarbonInterface
    {
        if ($tanggal === null) {
            return null;
        }

        if ($tanggal instanceof CarbonInterface) {
            return $tanggal;
        }

        return Carbon::parse($tanggal);
    }
}
