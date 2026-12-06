<?php

namespace Tests\Feature\Dashboard;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * The four chart partials of the shared dashboard layer.
 *
 * Rendered straight from a Blade string with sample data, because the screens
 * that will consume them do not exist yet: what is pinned here is the contract
 * the next two lanes build against — the component renders, its `role="img"`
 * carries a unique accessible name, and every chart offers the same
 * "Lihat angka" table so no figure is conveyed by geometry alone.
 */
class ChartComponentsTest extends TestCase
{
    public function test_the_meter_renders_its_label_and_its_table(): void
    {
        $html = Blade::render(
            '<x-chart.meter :percent="85.3" :value="8500000" :total="10000000" label="Pemakaian anggaran" />'
        );

        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringContainsString('aria-label="Pemakaian anggaran"', $html);
        $this->assertStringContainsString('85,3%', $html);
        $this->assertStringContainsString('Lihat angka', $html);
        $this->assertStringContainsString('<table', $html);
        $this->assertStringContainsString('Rp8.500.000', $html);
        $this->assertStringContainsString('Rp10.000.000', $html);
        // The three axis marks the reader anchors to.
        $this->assertStringContainsString('0%', $html);
        $this->assertStringContainsString('50%', $html);
        $this->assertStringContainsString('100%', $html);
        // Within the plan: no overrun sentence.
        $this->assertStringNotContainsString('Melebihi', $html);
    }

    public function test_the_meter_with_no_plan_says_so_instead_of_drawing_an_empty_bar(): void
    {
        $html = Blade::render('<x-chart.meter label="Pemakaian peralatan" />');

        $this->assertStringContainsString('aria-label="Pemakaian peralatan"', $html);
        $this->assertStringContainsString('Belum ada rencana', $html);
        // No bar is drawn at all — a zero-length bar would read as a figure.
        $this->assertStringNotContainsString('width:', $html);
        $this->assertStringContainsString('Lihat angka', $html);
    }

    public function test_the_meter_marks_an_overrun_with_a_clamped_bar_and_the_word(): void
    {
        $html = Blade::render(
            '<x-chart.meter :percent="140" :value="14000000" :total="10000000" label="Pemakaian konsumsi" />'
        );

        // Clamped to the track, and the overrun is carried by words too.
        $this->assertStringContainsString('width: 100.00%', $html);
        $this->assertStringContainsString('Melebihi', $html);
        $this->assertStringContainsString('var(--color-rust)', $html);
    }

    public function test_the_bars_render_every_row_its_value_and_the_fallback(): void
    {
        $html = Blade::render('<x-chart.bars label="Anggaran per kategori" :rows="$rows" />', ['rows' => [
            ['label' => 'Peralatan', 'value' => 20000000, 'percent' => null],
            ['label' => 'Konsumsi', 'value' => 5000000, 'percent' => null, 'over' => true],
        ]]);

        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringContainsString('aria-label="Anggaran per kategori"', $html);
        $this->assertStringContainsString('Peralatan', $html);
        $this->assertStringContainsString('Konsumsi', $html);
        $this->assertStringContainsString('Rp20.000.000', $html);
        $this->assertStringContainsString('Rp5.000.000', $html);
        // The shared axis carries its maximum.
        $this->assertStringContainsString('Melebihi', $html);
        $this->assertStringContainsString('Lihat angka', $html);
        $this->assertStringContainsString('<table', $html);
    }

    public function test_the_bars_sort_their_rows_largest_first(): void
    {
        $html = Blade::render('<x-chart.bars label="Urutan" :rows="$rows" format="raw" />', ['rows' => [
            ['label' => 'Kecil', 'value' => 1000],
            ['label' => 'Besar', 'value' => 9000],
            ['label' => 'Sedang', 'value' => 5000],
        ]]);

        $this->assertLessThan(
            strpos($html, 'Kecil'),
            strpos($html, 'Besar'),
            'The largest bar is not printed first.',
        );
    }

    public function test_the_stack_prints_each_label_and_its_count(): void
    {
        $html = Blade::render('<x-chart.stack label="Status event" :segments="$segments" />', ['segments' => [
            ['label' => 'Selesai', 'count' => 6, 'tone' => 'forest'],
            ['label' => 'Berlangsung', 'count' => 2],
            ['label' => 'Ditolak', 'count' => 0, 'tone' => 'rust'],
        ]]);

        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringContainsString('aria-label="Status event"', $html);

        // The legend names every segment and prints its count: colour is
        // never the only signal.
        $this->assertStringContainsString('Selesai', $html);
        $this->assertStringContainsString('Berlangsung', $html);
        $this->assertStringContainsString('Ditolak', $html);
        $this->assertStringContainsString('>6<', $html);
        $this->assertStringContainsString('>2<', $html);
        $this->assertStringContainsString('Total 8', $html);

        $this->assertStringContainsString('Lihat angka', $html);
        $this->assertStringContainsString('<table', $html);
    }

    public function test_the_stack_with_no_data_says_so(): void
    {
        $html = Blade::render('<x-chart.stack label="Status kosong" />');

        $this->assertStringContainsString('aria-label="Status kosong"', $html);
        $this->assertStringContainsString('Belum ada data', $html);
        $this->assertStringContainsString('Lihat angka', $html);
    }

    public function test_the_spark_draws_twelve_months_and_names_them_in_indonesian(): void
    {
        $values = [
            '2025-12' => 0,
            '2026-01' => 1500000,
            '2026-02' => 0,
            '2026-03' => 2000000,
            '2026-04' => 0,
            '2026-05' => 0,
            '2026-06' => 1000000,
            '2026-07' => 0,
            '2026-08' => 0,
            '2026-09' => 3000000,
            '2026-10' => 0,
            '2026-11' => 2500000,
        ];

        $html = Blade::render(
            '<x-chart.spark label="Belanja per bulan" :values="$values" />',
            ['values' => $values],
        );

        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringContainsString('aria-label="Belanja per bulan"', $html);

        // The Indonesian short forms, once per month column and once in the
        // fallback table.
        foreach (['Des', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov'] as $month) {
            $this->assertStringContainsString('>'.$month, $html, 'The month '.$month.' is missing.');
        }

        // A zero month is a 2px tick on the baseline, not a floating dash.
        $this->assertStringContainsString('height: 2px', $html);
        $this->assertStringContainsString('var(--color-hairline)', $html);

        $this->assertStringContainsString('Lihat angka', $html);
        $this->assertStringContainsString('Rp3.000.000', $html);
        $this->assertStringContainsString('<table', $html);
    }

    public function test_the_charts_carry_no_script_and_no_entrance_animation(): void
    {
        $meter = Blade::render('<x-chart.meter :percent="50" :value="5000" :total="10000" label="A" />');
        $bars = Blade::render('<x-chart.bars label="B" :rows="$rows" />', ['rows' => [['label' => 'x', 'value' => 1]]]);
        $stack = Blade::render('<x-chart.stack label="C" :segments="$segments" />', ['segments' => [['label' => 'x', 'count' => 1]]]);
        $spark = Blade::render('<x-chart.spark label="D" :values="$values" />', ['values' => ['2026-11' => 5]]);

        foreach ([$meter, $bars, $stack, $spark] as $html) {
            $this->assertStringNotContainsString('<script', $html);
            $this->assertStringNotContainsString('animation', $html);
            $this->assertStringNotContainsString('transition', $html);
        }
    }

    public function test_two_charts_on_one_screen_carry_two_labels(): void
    {
        $first = Blade::render('<x-chart.meter :percent="40" :value="4000" :total="10000" label="Peralatan" />');
        $second = Blade::render('<x-chart.meter :percent="60" :value="6000" :total="10000" label="Konsumsi" />');

        $this->assertStringContainsString('aria-label="Peralatan"', $first);
        $this->assertStringContainsString('aria-label="Konsumsi"', $second);

        // An explicit `aria-label` attribute wins over the `label` prop, so a
        // screen can name two instances of the same figure set apart.
        $explicit = Blade::render('<x-chart.meter :percent="10" label="Bawaan" aria-label="Peralatan bulan ini" />');

        $this->assertStringContainsString('aria-label="Peralatan bulan ini"', $explicit);
        $this->assertStringNotContainsString('aria-label="Bawaan"', $explicit);
    }
}
