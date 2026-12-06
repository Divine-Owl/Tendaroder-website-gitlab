<?php

namespace Tests\Feature\Dashboard;

use App\Dashboard\Metrics;
use App\Enums\BudgetEventStatus;
use App\Enums\EventStatus;
use App\Enums\EventVendorStatus;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KontenSitus;
use App\Models\Pengeluaran;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The four dashboards' shared aggregates (app/Dashboard/Metrics.php).
 *
 * The figures the four rewrite lanes consume are pinned here: zero-filled
 * vocabularies, the rejected line kept out of the plan, "no plan" returning a
 * null percentage rather than a 0%, the overrun flag, and the twelve-month
 * window's exact membership and order. A screen that renders one of these
 * numbers is only as true as this file.
 */
class MetricsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        // The memo lives for the process, and the process outlives a test.
        Metrics::reset();

        parent::tearDown();
    }

    public function test_the_event_status_counts_are_zero_filled_from_the_vocabulary(): void
    {
        $counts = Metrics::eventStatusCounts();

        // Every case has its row, in the workflow's own order, at zero.
        $this->assertSame(
            array_map(static fn (EventStatus $status): string => $status->value, EventStatus::cases()),
            array_keys($counts),
        );

        $this->assertSame(array_fill(0, count(EventStatus::cases()), 0), array_values($counts));

        Event::factory()->create(['status_event' => EventStatus::Berlangsung]);
        Event::factory()->count(2)->create(['status_event' => EventStatus::Selesai]);

        Metrics::reset();

        $counts = Metrics::eventStatusCounts();

        $this->assertSame(1, $counts[EventStatus::Berlangsung->value]);
        $this->assertSame(2, $counts[EventStatus::Selesai->value]);
        // Still zero-filled: a status nobody holds keeps its row.
        $this->assertSame(0, $counts[EventStatus::Ditolak->value]);
        $this->assertSame(0, $counts[EventStatus::Direncanakan->value]);
    }

    public function test_a_rejected_budget_is_excluded_from_the_total_and_the_category_split(): void
    {
        $event = Event::factory()->create();

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Peralatan',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Konsumsi',
            'kategori_biaya' => 'Konsumsi',
            'anggaran' => 4_000_000,
            'status_budget' => BudgetEventStatus::MenungguPersetujuan,
        ]);

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Dekorasi ditolak',
            'kategori_biaya' => 'Dekorasi',
            'anggaran' => 5_000_000,
            'status_budget' => BudgetEventStatus::Ditolak,
        ]);

        // The total: the two live lines, never the refused one.
        $this->assertSame(14_000_000, Metrics::budget()->anggaran);

        // The split: the refused line's category is absent entirely, not zero.
        $this->assertSame([
            'Peralatan' => 10_000_000,
            'Konsumsi' => 4_000_000,
        ], Metrics::budgetByCategory());
    }

    public function test_a_rejected_lines_expenses_never_reach_the_realisation(): void
    {
        $event = Event::factory()->create();

        $live = BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Peralatan',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $refused = BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Konsumsi',
            'anggaran' => 5_000_000,
            'status_budget' => BudgetEventStatus::Ditolak,
        ]);

        Pengeluaran::factory()->for($live, 'budgetEvent')->create(['jumlah' => 2_000_000]);
        Pengeluaran::factory()->for($refused, 'budgetEvent')->create(['jumlah' => 900_000]);

        // The expense follows its line: a line outside the plan takes its
        // spend with it, exactly as `BudgetSummary::ofQuery()` rules.
        $this->assertSame(2_000_000, Metrics::budget()->realisasi);

        $rows = Metrics::budgetByEvent();

        $this->assertCount(1, $rows);
        $this->assertSame(2_000_000, $rows[0]['realisasi']);
    }

    public function test_the_percentage_is_null_when_there_is_no_plan_to_divide_by(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Tanpa Rencana']);

        BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Peralatan',
            'anggaran' => 0,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $rows = Metrics::budgetByEvent();

        $this->assertCount(1, $rows);
        $this->assertSame(0, $rows[0]['anggaran']);
        // "No plan" is not "0% used": the percentage is absent, not zero.
        $this->assertNull($rows[0]['percent']);
        $this->assertFalse($rows[0]['over']);
    }

    public function test_over_is_true_only_when_the_realisation_passes_the_plan(): void
    {
        $exact = Event::factory()->create(['nama_event' => 'Pas']);
        $over = Event::factory()->create(['nama_event' => 'Lewat']);

        $exactLine = BudgetEvent::factory()->for($exact, 'event')->create([
            'anggaran' => 1_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $overLine = BudgetEvent::factory()->for($over, 'event')->create([
            'anggaran' => 1_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        Pengeluaran::factory()->for($exactLine, 'budgetEvent')->create(['jumlah' => 1_000_000]);
        Pengeluaran::factory()->for($overLine, 'budgetEvent')->create(['jumlah' => 1_500_000]);

        $rows = collect(Metrics::budgetByEvent())->keyBy('name');

        // Spending the plan exactly is not an overrun.
        $this->assertFalse($rows['Pas']['over']);
        $this->assertSame(100.0, $rows['Pas']['percent']);

        $this->assertTrue($rows['Lewat']['over']);
        $this->assertSame(150.0, $rows['Lewat']['percent']);
    }

    public function test_the_spend_window_is_the_last_months_oldest_first(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-15 09:00:00'));

        $line = BudgetEvent::factory()->create(['anggaran' => 1_000_000]);

        // Inside the three-month window.
        Pengeluaran::factory()->for($line, 'budgetEvent')->create([
            'tanggal_pengeluaran' => '2026-09-30',
            'jumlah' => 1_500_000,
        ]);

        Pengeluaran::factory()->for($line, 'budgetEvent')->create([
            'tanggal_pengeluaran' => '2026-09-01',
            'jumlah' => 500_000,
        ]);

        Pengeluaran::factory()->for($line, 'budgetEvent')->create([
            'tanggal_pengeluaran' => '2026-11-02',
            'jumlah' => 2_000_000,
        ]);

        // Outside the window: the month before it, and next year.
        Pengeluaran::factory()->for($line, 'budgetEvent')->create([
            'tanggal_pengeluaran' => '2026-08-31',
            'jumlah' => 9_000_000,
        ]);

        Pengeluaran::factory()->for($line, 'budgetEvent')->create([
            'tanggal_pengeluaran' => '2027-01-05',
            'jumlah' => 7_000_000,
        ]);

        $series = Metrics::spendByMonth(3);

        // Exactly the window, oldest first, the empty month zero-filled.
        $this->assertSame(['2026-09', '2026-10', '2026-11'], array_keys($series));
        $this->assertSame([
            '2026-09' => 2_000_000,
            '2026-10' => 0,
            '2026-11' => 2_000_000,
        ], $series);

        // The default window is twelve whole months ending this month.
        $series = Metrics::spendByMonth();

        $this->assertCount(12, $series);
        $this->assertSame('2025-12', array_key_first($series));
        $this->assertSame('2026-11', array_key_last($series));
        // The August spend is inside the twelve-month window and outside the
        // three-month one; next year's is outside both.
        $this->assertSame(9_000_000, $series['2026-08']);
        $this->assertArrayNotHasKey('2027-01', $series);
        $this->assertArrayNotHasKey('2025-11', $series);

        Metrics::reset();

        // And with no spend at all, twelve months of honest zeroes.
        Pengeluaran::query()->forceDelete();

        $series = Metrics::spendByMonth();

        $this->assertCount(12, $series);
        $this->assertSame(array_fill(0, 12, 0), array_values($series));
    }

    public function test_the_pending_counts_are_the_three_approval_queues(): void
    {
        BudgetEvent::factory()->count(2)->create([
            'status_budget' => BudgetEventStatus::MenungguPersetujuan,
        ]);
        BudgetEvent::factory()->create(['status_budget' => BudgetEventStatus::Disetujui]);

        EventVendor::factory()->create();
        EventVendor::factory()->create(['status_vendor' => EventVendorStatus::Disetujui]);

        KontenSitus::factory()->menunggu()->create();
        KontenSitus::factory()->create();

        $this->assertSame([
            'budgets' => 2,
            'vendors' => 1,
            'content' => 1,
        ], Metrics::pending());
    }

    public function test_the_overspend_list_is_the_excess_largest_first(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $tenda = BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Peralatan',
            'anggaran' => 1_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $konsumsi = BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Konsumsi',
            'anggaran' => 2_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        // Within the plan: absent from the list.
        $sound = BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Sound System',
            'anggaran' => 3_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        Pengeluaran::factory()->for($tenda, 'budgetEvent')->create(['jumlah' => 1_400_000]);
        Pengeluaran::factory()->for($konsumsi, 'budgetEvent')->create(['jumlah' => 2_900_000]);
        Pengeluaran::factory()->for($sound, 'budgetEvent')->create(['jumlah' => 3_000_000]);

        $rows = Metrics::overspend();

        $this->assertSame([
            ['event' => 'Seminar Teknologi', 'category' => 'Konsumsi', 'amount' => 900_000],
            ['event' => 'Seminar Teknologi', 'category' => 'Peralatan', 'amount' => 400_000],
        ], $rows);
    }

    public function test_every_figure_is_memoised_until_it_is_reset(): void
    {
        Event::factory()->create();

        $this->assertSame(1, Metrics::eventStatusCounts()[EventStatus::Direncanakan->value]);

        // A second event lands after the memo captured the first count: the
        // request keeps its one read, so four screens cannot disagree.
        Event::factory()->create();

        $this->assertSame(1, Metrics::eventStatusCounts()[EventStatus::Direncanakan->value]);

        Metrics::reset();

        $this->assertSame(2, Metrics::eventStatusCounts()[EventStatus::Direncanakan->value]);
    }

    public function test_the_per_event_split_adds_up_to_the_whole_plan(): void
    {
        BudgetEvent::factory()->count(3)->create([
            'anggaran' => 1_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $total = Metrics::budget()->anggaran;

        $this->assertSame(
            $total,
            array_sum(array_column(Metrics::budgetByEvent(10), 'anggaran')),
        );
    }
}
