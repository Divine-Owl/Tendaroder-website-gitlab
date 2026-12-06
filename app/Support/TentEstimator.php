<?php

namespace App\Support;

/**
 * The tent-size and price estimate behind `/kalkulator`.
 *
 * Pure arithmetic — no database, no request, no formatting. The controller
 * hands it a headcount, a layout, the catalogue's listed sizes and the item's
 * per-m² rate; it answers the floor area, the size to suggest and the price at
 * that rate. An ESTIMATE, never a quotation: the team confirms both figures
 * after seeing the venue.
 */
final class TentEstimator
{
    /**
     * Floor area one guest needs, in m², per layout.
     *
     * A planning heuristic, not company policy: standing receptions pack
     * tighter than round-table banquets, and an expo aisle needs the most.
     * Calibrated for comfortable circulation, not the densest legal packing.
     */
    public const DENSITY = [
        'berdiri' => 0.8,
        'banquet' => 1.8,
        'booth' => 3.0,
    ];

    /**
     * The smallest tent worth erecting — 4×6, the catalogue's entry tier.
     *
     * A planning heuristic, not company policy.
     */
    public const MIN_AREA = 24;

    /**
     * The headcount ceiling the estimate is calibrated for.
     *
     * A planning heuristic, not a limit on what the team can build: a larger
     * event is quoted by hand.
     */
    public const MAX_HEADCOUNT = 5000;

    /**
     * The layouts the estimate understands.
     *
     * @var list<string>
     */
    public const LAYOUTS = ['berdiri', 'banquet', 'booth'];

    /**
     * How far a listed size may overshoot the needed area before the tool
     * proposes a custom span instead.
     *
     * The catalogue's tiers are spaced unevenly (48 m² jumps to 120 m²), so
     * rounding every requirement up to the next tier would quote an event
     * two and a half times the tent it needs. Below this ratio the listed
     * tier wins — it is what the team actually erects — and above it the
     * estimate grows the length at the tier's own width.
     *
     * A planning heuristic, not company policy.
     */
    public const MAX_OVERSHOOT = 1.25;

    /**
     * The estimate for one headcount under one layout at one tent's rate.
     *
     * Null is the "no estimate" answer — an unknown layout, a headcount below
     * one, or no listed size to price against — so the caller renders the
     * empty state instead of a figure it would have to explain.
     *
     * `area` is the floor the guests need; `billedArea` is the tent that gets
     * erected for it, which is what the price is charged on. A listed tier
     * larger than the requirement must not be quoted at the requirement's
     * area: the catalogue prices that tier at its own size.
     *
     * `$module` is the tent's bay side in metres for a modular tent (Serut,
     * Transparan): its spans come in whole bays, so a custom size is a
     * multiple of the bay rather than any length. `null` leaves the span
     * free-form, as the Konvensional frame allows.
     *
     * @param  list<array{label: string, area: int}>  $packages
     * @return array{
     *     headcount: int,
     *     layout: string,
     *     density: float,
     *     area: int,
     *     billedArea: int,
     *     label: string,
     *     custom: bool,
     *     module: int|null,
     *     price: int,
     *     perPerson: int,
     *     rate: int
     * }|null
     */
    public static function estimate(int $headcount, string $layout, array $packages, int $ratePerM2, ?int $module = null): ?array
    {
        $density = self::DENSITY[$layout] ?? null;

        if ($headcount < 1 || $density === null || $packages === []) {
            return null;
        }

        // The ceiling clamps rather than refuses: a visitor who asks about a
        // bigger event still deserves the largest estimate the tool stands
        // behind.
        $headcount = min($headcount, self::MAX_HEADCOUNT);

        // The epsilon absorbs binary-float overshoot in a product like
        // 100 × 0.8 (80.00000000000001): without it the ceiling would add a
        // whole square metre nobody asked for.
        $area = (int) max(self::MIN_AREA, ceil($headcount * $density - 1e-9));

        $size = self::size($area, $packages, $module);
        $price = $size['area'] * $ratePerM2;

        return [
            'headcount' => $headcount,
            'layout' => $layout,
            'density' => $density,
            'area' => $area,
            'billedArea' => $size['area'],
            'label' => $size['label'],
            'custom' => $size['custom'],
            'module' => $module,
            'price' => $price,
            'perPerson' => intdiv($price, $headcount),
            'rate' => $ratePerM2,
        ];
    }

    /**
     * The bay side of a modular tent, or null when the frame is free-form.
     *
     * Read from the smallest listed tier: a tent whose entry size is a square
     * (Serut 12×12, Transparan 10×10) is built from square bays, so it grows
     * in whole bays. The Konvensional entry tier is 4×6 — not square — and its
     * spans are cut to order.
     *
     * @param  list<array{label: string, area: int}>  $packages
     */
    public static function module(array $packages): ?int
    {
        $smallest = null;

        foreach ($packages as $package) {
            if ($smallest === null || (int) $package['area'] < (int) $smallest['area']) {
                $smallest = $package;
            }
        }

        if ($smallest === null) {
            return null;
        }

        $dimensions = self::dimensions((string) $smallest['label']);

        if ($dimensions === null || $dimensions[0] !== $dimensions[1]) {
            return null;
        }

        return $dimensions[0];
    }

    /**
     * The width and length of a size label — "4×6" → [4, 6].
     *
     * The one home of that reading: the controller builds each package's area
     * from it, and the estimator builds a custom size's width from it.
     *
     * @return array{0: int, 1: int}|null
     */
    public static function dimensions(string $label): ?array
    {
        if (preg_match('/^(\d+)\s*[×x]\s*(\d+)$/u', trim($label), $match) !== 1) {
            return null;
        }

        $width = (int) $match[1];
        $length = (int) $match[2];

        return $width > 0 && $length > 0 ? [$width, $length] : null;
    }

    /**
     * The listed size that fits, a bay multiple for a modular tent, or a
     * custom span when the next tier would overshoot.
     *
     * A free-form tent keeps a listed tier's width and extends its length to
     * whole metres, because the width is the span the frame itself fixes. A
     * modular tent cannot be cut: it grows in square bays, so its size is the
     * smallest whole number of bays that holds the guests.
     *
     * @param  list<array{label: string, area: int}>  $packages
     * @return array{label: string, custom: bool, area: int}
     */
    private static function size(int $area, array $packages, ?int $module): array
    {
        $sizes = array_values($packages);

        usort($sizes, static fn (array $a, array $b): int => (int) $a['area'] <=> (int) $b['area']);

        if ($module !== null) {
            return self::bays($area, $module, $sizes);
        }

        foreach ($sizes as $package) {
            $listed = (int) $package['area'];

            if ($listed < $area) {
                continue;
            }

            if ($listed <= $area * self::MAX_OVERSHOOT) {
                return [
                    'label' => self::label((string) $package['label']),
                    'custom' => false,
                    'area' => $listed,
                ];
            }

            return self::custom($area, (string) $package['label']);
        }

        return self::custom($area, (string) $sizes[count($sizes) - 1]['label']);
    }

    /**
     * The smallest whole number of bays that holds the requirement.
     *
     * @param  list<array{label: string, area: int}>  $sizes  sorted smallest first
     * @return array{label: string, custom: bool, area: int}
     */
    private static function bays(int $area, int $module, array $sizes): array
    {
        $bay = $module * $module;
        $count = max(1, (int) ceil($area / $bay));
        $erected = $bay * $count;

        // A bay multiple that the catalogue already lists is a listed size,
        // not a custom one — the page must not call Transparan's 10 × 20
        // "ukuran khusus" when the catalogue sells it.
        $listed = in_array($erected, array_map(static fn (array $p): int => (int) $p['area'], $sizes), true);

        return [
            'label' => self::spans($module, $module * $count, $sizes),
            'custom' => ! $listed,
            'area' => $erected,
        ];
    }

    /**
     * The erected length, written as the fewest listed bays that make it.
     *
     * A frame is quoted as what gets stacked, not as a bare span: Serut's
     * 24 metres read "2 × 12 × 12 m", and Transparan's 30 metre row reads
     * "10 × 20 m + 10 × 10 m" rather than three 10-metre bays — the smaller
     * count is the smaller build and the smaller price. A single bay reads as
     * the plain listed size, so a listed tier never looks like a custom order.
     *
     * @param  list<array{label: string, area: int}>  $sizes
     */
    private static function spans(int $module, int $length, array $sizes): string
    {
        $lengths = [];

        foreach ($sizes as $package) {
            $dimensions = self::dimensions((string) $package['label']);

            // Only the item's own bays count: a width that differs from the
            // module belongs to another tent's frame.
            if ($dimensions !== null && $dimensions[0] === $module) {
                $lengths[] = $dimensions[1];
            }
        }

        if ($lengths === []) {
            $lengths = [$module];
        }

        // Longest first: fewer, larger bays is the minimal build.
        rsort($lengths);

        $terms = [];
        $remaining = $length;

        foreach ($lengths as $bayLength) {
            if ($remaining < $bayLength) {
                continue;
            }

            $count = intdiv($remaining, $bayLength);
            $remaining -= $count * $bayLength;
            $terms[] = self::term($count, $module, $bayLength);
        }

        // A length no listed bay divides still has to be answered: one span of
        // what is left, at the frame's own width.
        if ($remaining > 0) {
            $terms[] = self::term(1, $module, $remaining);
        }

        return implode(' + ', $terms);
    }

    /**
     * One bay group — "2 × 12 × 12 m", or "10 × 20 m" when it is a single bay.
     */
    private static function term(int $count, int $width, int $length): string
    {
        return $count > 1
            ? $count.' × '.$width.' × '.$length.' m'
            : $width.' × '.$length.' m';
    }

    /**
     * A span of the required area at a listed tier's width, in whole metres.
     *
     * @return array{label: string, custom: bool, area: int}
     */
    private static function custom(int $area, string $tier): array
    {
        $dimensions = self::dimensions($tier);

        // A label nobody can read a span from falls back to a square, so the
        // estimate still answers with a size rather than nothing.
        $width = $dimensions === null ? (int) ceil(sqrt($area)) : $dimensions[0];
        $length = (int) ceil($area / $width);

        return [
            'label' => $width.' × '.$length.' m',
            'custom' => true,
            'area' => $width * $length,
        ];
    }

    /**
     * A listed tier in the display form the page uses — "4×6" → "4 × 6 m".
     */
    private static function label(string $tier): string
    {
        $dimensions = self::dimensions($tier);

        return $dimensions === null
            ? trim($tier)
            : $dimensions[0].' × '.$dimensions[1].' m';
    }
}
