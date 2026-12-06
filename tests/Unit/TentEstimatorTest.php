<?php

namespace Tests\Unit;

use App\Support\TentEstimator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The calculator's arithmetic, without a database or a request in sight.
 *
 * The figures are the prices the catalogue already carries at the committed
 * per-m² rates, so a change to the rounding or to the size tiers shows up here
 * before it reaches a visitor.
 */
class TentEstimatorTest extends TestCase
{
    /**
     * Tenda Roder Konvensional's four listed sizes (Rp45.000/m²).
     *
     * @var list<array{label: string, area: int}>
     */
    private const KONVENSIONAL = [
        ['label' => '4×6', 'area' => 24],
        ['label' => '6×8', 'area' => 48],
        ['label' => '8×15', 'area' => 120],
        ['label' => '10×20', 'area' => 200],
    ];

    /**
     * Serut's only listed size: one 12-metre bay (Rp55.000/m²).
     *
     * @var list<array{label: string, area: int}>
     */
    private const SERUT = [
        ['label' => '12×12', 'area' => 144],
    ];

    /**
     * Transparan's two listed sizes, both whole 10-metre bays (Rp80.000/m²).
     *
     * @var list<array{label: string, area: int}>
     */
    private const TRANSPARAN = [
        ['label' => '10×10', 'area' => 100],
        ['label' => '10×20', 'area' => 200],
    ];

    private const RATE = 45_000;

    private const RATE_SERUT = 55_000;

    private const RATE_TRANSPARAN = 80_000;

    #[Test]
    public function each_layout_carries_its_own_density(): void
    {
        $berdiri = TentEstimator::estimate(100, 'berdiri', self::KONVENSIONAL, self::RATE);
        $banquet = TentEstimator::estimate(100, 'banquet', self::KONVENSIONAL, self::RATE);
        $booth = TentEstimator::estimate(100, 'booth', self::KONVENSIONAL, self::RATE);

        $this->assertSame(80, $berdiri['area']);
        $this->assertSame(180, $banquet['area']);
        $this->assertSame(300, $booth['area']);

        // The decimals are the documented densities, not a figure recomputed
        // from the area.
        $this->assertSame(0.8, $berdiri['density']);
        $this->assertSame(1.8, $banquet['density']);
        $this->assertSame(3.0, $booth['density']);
    }

    #[Test]
    public function the_area_never_falls_below_the_smallest_rentable_tent(): void
    {
        // 10 banquet guests ask for 18 m² — below the 4×6 floor, so the
        // estimate answers with the smallest tent that can be rented.
        $estimate = TentEstimator::estimate(10, 'banquet', self::KONVENSIONAL, self::RATE);

        $this->assertSame(24, $estimate['area']);
        $this->assertSame('4 × 6 m', $estimate['label']);
        $this->assertFalse($estimate['custom']);
    }

    #[Test]
    public function the_area_rounds_up_to_whole_square_metres(): void
    {
        // 16 standing guests = 12,8 m² → 13 m² → still under the floor.
        $this->assertSame(24, TentEstimator::estimate(16, 'berdiri', self::KONVENSIONAL, self::RATE)['area']);

        // 20 standing guests = 16 m² — the floor is what lifts it, not a
        // rounding error.
        $this->assertSame(24, TentEstimator::estimate(20, 'berdiri', self::KONVENSIONAL, self::RATE)['area']);

        // 101 standing guests = 80,8 m² → 81 m², a whole metre beyond 80.
        $this->assertSame(81, TentEstimator::estimate(101, 'berdiri', self::KONVENSIONAL, self::RATE)['area']);

        // 100 standing guests = exactly 80 m²: the float product lands a hair
        // over 80 and must not be rounded up to 81.
        $this->assertSame(80, TentEstimator::estimate(100, 'berdiri', self::KONVENSIONAL, self::RATE)['area']);
    }

    #[Test]
    public function it_suggests_the_smallest_listed_size_that_fits(): void
    {
        // [guests, area needed, listed size, area billed]
        $cases = [
            [13, 24, '4 × 6 m', 24],
            [26, 47, '6 × 8 m', 48],
            [66, 119, '8 × 15 m', 120],
            [111, 200, '10 × 20 m', 200],
        ];

        foreach ($cases as [$headcount, $area, $label, $billed]) {
            $estimate = TentEstimator::estimate($headcount, 'banquet', self::KONVENSIONAL, self::RATE);

            $this->assertSame($area, $estimate['area'], "Wrong requirement for {$headcount} guests.");
            $this->assertSame($label, $estimate['label'], "Wrong size for {$headcount} guests.");
            $this->assertSame($billed, $estimate['billedArea'], "Wrong billed area for {$headcount} guests.");
            $this->assertFalse($estimate['custom'], "A listed size is not custom ({$headcount} guests).");
        }
    }

    #[Test]
    public function beyond_the_largest_tier_it_extends_the_length_as_a_custom_size(): void
    {
        // 300 banquet guests = 540 m², past the 10×20 (200 m²). The widest
        // tier's width (10 m) is kept; the length grows to whole metres.
        $estimate = TentEstimator::estimate(300, 'banquet', self::KONVENSIONAL, self::RATE);

        $this->assertSame(540, $estimate['area']);
        $this->assertSame('10 × 54 m', $estimate['label']);
        $this->assertTrue($estimate['custom']);

        // 84 booth guests = 252 m² → 26 metres of the same 10-metre span.
        $estimate = TentEstimator::estimate(84, 'booth', self::KONVENSIONAL, self::RATE);

        $this->assertSame(252, $estimate['area']);
        $this->assertSame('10 × 26 m', $estimate['label']);
        $this->assertTrue($estimate['custom']);
    }

    #[Test]
    public function the_price_is_the_area_times_the_rate(): void
    {
        $estimate = TentEstimator::estimate(300, 'banquet', self::KONVENSIONAL, self::RATE);

        $this->assertSame(24_300_000, $estimate['price']);
        $this->assertSame(self::RATE, $estimate['rate']);
    }

    #[Test]
    public function the_konvensional_four_by_six_tier_matches_the_catalogue_price(): void
    {
        $estimate = TentEstimator::estimate(13, 'banquet', self::KONVENSIONAL, self::RATE);

        $this->assertSame(24, $estimate['area']);
        $this->assertSame(1_080_000, $estimate['price']);
    }

    #[Test]
    public function it_reports_the_price_per_person(): void
    {
        $this->assertSame(81_000, TentEstimator::estimate(300, 'banquet', self::KONVENSIONAL, self::RATE)['perPerson']);

        // A whole-rupiah answer. 101 standing guests need 81 m², and the next
        // tier (120 m²) overshoots it by 48%, so the estimate grows a custom
        // 8 × 11 m (88 m²) instead: 88 × Rp45.000 = Rp3.960.000, and 101
        // guests divide it to 39.207,9 — the floor, never a fraction.
        $this->assertSame(39_207, TentEstimator::estimate(101, 'berdiri', self::KONVENSIONAL, self::RATE)['perPerson']);
    }

    #[Test]
    public function a_listed_tier_is_priced_at_its_own_area_not_the_requirement(): void
    {
        // 26 banquet guests need 47 m². The smallest tier that fits is 6×8
        // (48 m²), and the catalogue prices that tent at Rp2.160.000. Charging
        // the requirement (47 m² = Rp2.115.000) would contradict the size
        // printed beside it on the same screen.
        $estimate = TentEstimator::estimate(26, 'banquet', self::KONVENSIONAL, self::RATE);

        $this->assertSame(47, $estimate['area']);
        $this->assertSame(48, $estimate['billedArea']);
        $this->assertSame('6 × 8 m', $estimate['label']);
        $this->assertFalse($estimate['custom']);
        $this->assertSame(2_160_000, $estimate['price']);
    }

    #[Test]
    public function a_tier_that_overshoots_far_beyond_the_need_becomes_a_custom_span(): void
    {
        // 101 standing guests need 81 m²; the next tier is 120 m², a 48%
        // overshoot — past MAX_OVERSHOOT, so the length grows at the 8-metre
        // span instead of quoting the larger tent.
        $estimate = TentEstimator::estimate(101, 'berdiri', self::KONVENSIONAL, self::RATE);

        $this->assertSame(81, $estimate['area']);
        $this->assertSame('8 × 11 m', $estimate['label']);
        $this->assertTrue($estimate['custom']);
        $this->assertSame(88, $estimate['billedArea']);
        $this->assertSame(3_960_000, $estimate['price']);
    }

    #[Test]
    public function a_modular_tent_grows_in_whole_bays(): void
    {
        // Serut is built from 12-metre bays, so 150 banquet guests (270 m²)
        // cannot be cut to 12 × 23: the next whole bay gives two bays of
        // 12 × 12, quoted as what gets stacked.
        $estimate = TentEstimator::estimate(150, 'banquet', self::SERUT, self::RATE_SERUT, 12);

        $this->assertSame(270, $estimate['area']);
        $this->assertSame('2 × 12 × 12 m', $estimate['label']);
        $this->assertSame(288, $estimate['billedArea']);
        $this->assertTrue($estimate['custom']);
        $this->assertSame(15_840_000, $estimate['price']);
        $this->assertSame(12, $estimate['module']);
    }

    #[Test]
    public function a_modular_tent_with_two_listed_sizes_stacks_the_larger_bay_first(): void
    {
        // 150 banquet guests need 270 m² → three 10-metre rows = 300 m². The
        // row is 30 metres: one 20-metre bay plus one 10-metre bay, not three
        // 10-metre bays — the minimal build is the cheaper one.
        $estimate = TentEstimator::estimate(150, 'banquet', self::TRANSPARAN, self::RATE_TRANSPARAN, 10);

        $this->assertSame(270, $estimate['area']);
        $this->assertSame('10 × 20 m + 10 × 10 m', $estimate['label']);
        $this->assertSame(300, $estimate['billedArea']);
        $this->assertTrue($estimate['custom']);
        $this->assertSame(24_000_000, $estimate['price']);

        // 222 banquet guests need 400 m² → a 40-metre row = two 20-metre bays.
        $longer = TentEstimator::estimate(222, 'banquet', self::TRANSPARAN, self::RATE_TRANSPARAN, 10);

        $this->assertSame('2 × 10 × 20 m', $longer['label']);
        $this->assertSame(400, $longer['billedArea']);
    }

    #[Test]
    public function a_modular_tent_that_lands_on_a_listed_bay_is_not_custom(): void
    {
        // Serut's listed 12×12 is one bay; 80 banquet guests need 144 m².
        $serut = TentEstimator::estimate(80, 'banquet', self::SERUT, self::RATE_SERUT, 12);

        $this->assertSame('12 × 12 m', $serut['label']);
        $this->assertFalse($serut['custom']);
        $this->assertSame(7_920_000, $serut['price']);

        // Transparan's listed 10×20 is two bays; 100 guests need 180 m².
        $transparan = TentEstimator::estimate(100, 'banquet', self::TRANSPARAN, self::RATE_TRANSPARAN, 10);

        $this->assertSame('10 × 20 m', $transparan['label']);
        $this->assertFalse($transparan['custom']);
        $this->assertSame(16_000_000, $transparan['price']);
    }

    #[Test]
    public function the_bay_side_is_read_from_a_square_entry_tier(): void
    {
        // Serut 12×12 and Transparan 10×10 are square, so both are modular.
        $this->assertSame(12, TentEstimator::module(self::SERUT));
        $this->assertSame(10, TentEstimator::module(self::TRANSPARAN));

        // Konvensional's entry tier is 4×6 — not square — so its spans are cut
        // to order and no bay constrains them.
        $this->assertNull(TentEstimator::module(self::KONVENSIONAL));
        $this->assertNull(TentEstimator::module([]));
    }

    #[Test]
    public function a_headcount_above_the_ceiling_is_clamped(): void
    {
        $estimate = TentEstimator::estimate(9_000, 'banquet', self::KONVENSIONAL, self::RATE);

        $this->assertSame(TentEstimator::MAX_HEADCOUNT, $estimate['headcount']);
        $this->assertSame(9_000, $estimate['area']);
        $this->assertSame(405_000_000, $estimate['price']);
    }

    #[Test]
    public function a_headcount_below_one_has_no_estimate(): void
    {
        $this->assertNull(TentEstimator::estimate(0, 'banquet', self::KONVENSIONAL, self::RATE));
        $this->assertNull(TentEstimator::estimate(-12, 'berdiri', self::KONVENSIONAL, self::RATE));
    }

    #[Test]
    public function an_unknown_layout_has_no_estimate(): void
    {
        $this->assertNull(TentEstimator::estimate(100, 'teater', self::KONVENSIONAL, self::RATE));
        $this->assertNull(TentEstimator::estimate(100, '', self::KONVENSIONAL, self::RATE));
    }

    #[Test]
    public function a_tent_without_a_listed_size_has_no_estimate(): void
    {
        $this->assertNull(TentEstimator::estimate(100, 'banquet', [], self::RATE));
    }

    #[Test]
    public function a_size_label_reads_as_its_two_spans(): void
    {
        $this->assertSame([4, 6], TentEstimator::dimensions('4×6'));
        $this->assertSame([10, 20], TentEstimator::dimensions('10x20'));
        $this->assertSame([12, 12], TentEstimator::dimensions(' 12 × 12 '));
        $this->assertNull(TentEstimator::dimensions('besar'));
    }
}
