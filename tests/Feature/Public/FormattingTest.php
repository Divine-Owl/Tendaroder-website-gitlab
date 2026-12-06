<?php

namespace Tests\Feature\Public;

use App\Support\Rupiah;
use App\Support\Tanggal;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The two formatters the public pages read (Task 30).
 *
 * Every date and every money figure on the public register goes through one
 * of them, so a page can never render `5 Juni 2026` in one place and
 * `05/06/2026` in another. The date helper is this phase's own; the money
 * formatter is the project's one home and is asserted here only to prove the
 * public pages and the budget register agree on the format.
 */
class FormattingTest extends TestCase
{
    #[Test]
    public function it_names_the_twelve_months(): void
    {
        $months = Tanggal::bulan();

        $this->assertCount(12, $months);
        $this->assertSame('Januari', $months[1]);
        $this->assertSame('Februari', $months[2]);
        $this->assertSame('Maret', $months[3]);
        $this->assertSame('April', $months[4]);
        $this->assertSame('Mei', $months[5]);
        $this->assertSame('Juni', $months[6]);
        $this->assertSame('Juli', $months[7]);
        $this->assertSame('Agustus', $months[8]);
        $this->assertSame('September', $months[9]);
        $this->assertSame('Oktober', $months[10]);
        $this->assertSame('November', $months[11]);
        $this->assertSame('Desember', $months[12]);
    }

    #[Test]
    public function it_writes_a_date_the_indonesian_way(): void
    {
        $this->assertSame('5 Juni 2026', Tanggal::panjang(Carbon::parse('2026-06-05')));
        $this->assertSame('5 Juni 2026', Tanggal::panjang('2026-06-05'));
        $this->assertSame('1 Januari 2024', Tanggal::panjang('2024-01-01'));
    }

    #[Test]
    public function it_writes_a_date_with_its_time(): void
    {
        $this->assertSame('5 Juni 2026, 14.30', Tanggal::panjangWaktu(Carbon::parse('2026-06-05 14:30')));
    }

    #[Test]
    public function it_falls_back_to_a_dash_when_there_is_no_date(): void
    {
        $this->assertSame('—', Tanggal::formatOrDash(null));
        $this->assertSame('—', Tanggal::panjang(null));
    }

    #[Test]
    public function it_formats_money_through_the_project_formatter(): void
    {
        $this->assertSame('Rp10.000.000', Rupiah::format(10_000_000));
        $this->assertSame('Rp1.500.000', Rupiah::format(1_500_000));
        $this->assertSame('Rp0', Rupiah::format(0));
    }

    #[Test]
    public function it_falls_back_to_a_dash_when_there_is_no_amount(): void
    {
        $this->assertSame('—', Rupiah::formatOrDash(null));
        $this->assertSame('Rp10.000.000', Rupiah::formatOrDash(10_000_000));
    }

    #[Test]
    public function it_never_refuses_a_negative_amount(): void
    {
        // A negative `sisa` is a figure, not an error: the budget register
        // renders it when a line is overspent, so the formatter renders it
        // instead of throwing.
        $this->assertSame('Rp-1.500.000', Rupiah::format(-1_500_000));
        $this->assertSame('Rp0', Rupiah::format(0));
    }
}
