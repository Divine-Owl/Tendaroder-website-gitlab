<?php

namespace Tests\Feature\Budget;

use App\Budget\BudgetSummary;
use App\Enums\BudgetEventStatus;
use App\Enums\BudgetLimitStatus;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\Pengeluaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_budget_belongs_to_an_event_and_an_expense_to_a_budget(): void
    {
        $event = Event::factory()->create();
        $budget = BudgetEvent::factory()->for($event, 'event')->create();
        $expense = Pengeluaran::factory()->for($budget, 'budgetEvent')->create();

        $this->assertTrue($budget->event->is($event));
        $this->assertTrue($expense->budgetEvent->is($budget));
    }

    public function test_a_budget_realisasi_is_the_sum_of_its_live_expenses(): void
    {
        $budget = BudgetEvent::factory()->create(['anggaran' => 5_000_000]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 1_800_000]);
        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 1_400_000]);

        $this->assertSame(3_200_000, $budget->realisasi());
    }

    public function test_a_deactivated_expense_leaves_the_realisasi(): void
    {
        $budget = BudgetEvent::factory()->create();

        $expense = Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 1_800_000]);
        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 1_400_000]);

        $expense->delete();

        $this->assertSame(1_400_000, $budget->realisasi());

        // The row itself survives, so the ledger and the audit trail keep
        // their referent.
        $this->assertNull(Pengeluaran::find($expense->id));
        $this->assertNotNull(Pengeluaran::withTrashed()->find($expense->id));
        $this->assertDatabaseHas('pengeluaran', ['id' => $expense->id]);
    }

    public function test_the_summary_arithmetic_matches_the_spec_example(): void
    {
        // The specification's own worked example (concept/07-budgeting.md:96-115):
        // five lines of Rp10.000.000 with Rp8.500.000 spent.
        $event = Event::factory()->create();

        $lines = [
            ['Penyewaan Tenda', 2_000_000, 1_800_000],
            ['Sound System', 1_500_000, 1_400_000],
            ['Konsumsi', 3_000_000, 2_800_000],
            ['Dekorasi', 1_000_000, 900_000],
            ['Biaya Lain-lain', 2_500_000, 1_600_000],
        ];

        foreach ($lines as [$nama, $anggaran, $realisasi]) {
            $budget = BudgetEvent::factory()->for($event, 'event')->create([
                'nama_anggaran' => $nama,
                'anggaran' => $anggaran,
                'status_budget' => BudgetEventStatus::Disetujui,
            ]);

            Pengeluaran::factory()->for($budget, 'budgetEvent')->create([
                'jumlah' => $realisasi,
            ]);
        }

        $summary = BudgetSummary::ofEvent($event);

        $this->assertSame(10_000_000, $summary->anggaran);
        $this->assertSame(8_500_000, $summary->realisasi);
        $this->assertSame(1_500_000, $summary->sisa());
        $this->assertSame(850, $summary->usagePercentTenths());
        $this->assertSame('85%', BudgetSummary::formatPercent($summary->usagePercentTenths()));
        $this->assertSame(BudgetLimitStatus::DalamBatas, $summary->statusBatas());
    }

    public function test_the_summary_reports_melebihi_past_the_budget(): void
    {
        $summary = new BudgetSummary(10_000_000, 10_500_000);

        $this->assertSame(BudgetLimitStatus::Melebihi, $summary->statusBatas());
        $this->assertSame(-500_000, $summary->sisa());
        $this->assertSame('105%', BudgetSummary::formatPercent($summary->usagePercentTenths()));
    }

    public function test_the_summary_is_undefined_at_a_zero_budget(): void
    {
        $empty = new BudgetSummary(0, 0);

        // No budget to divide by: a `0%` there would be a lie, so the
        // percentage is undefined and the limit status is the comparison
        // alone — no division, no special case.
        $this->assertNull($empty->usagePercentTenths());
        $this->assertSame('—', BudgetSummary::formatPercent($empty->usagePercentTenths()));
        $this->assertSame(BudgetLimitStatus::DalamBatas, $empty->statusBatas());

        $spent = new BudgetSummary(0, 500_000);

        $this->assertNull($spent->usagePercentTenths());
        $this->assertSame(BudgetLimitStatus::Melebihi, $spent->statusBatas());
    }

    public function test_the_percentage_keeps_one_decimal_when_it_is_not_whole(): void
    {
        $summary = new BudgetSummary(3_000_000, 1_000_000);

        $this->assertSame(333, $summary->usagePercentTenths());
        $this->assertSame('33,3%', BudgetSummary::formatPercent($summary->usagePercentTenths()));
    }

    public function test_a_rejected_line_is_outside_the_totals(): void
    {
        $event = Event::factory()->create();

        $approved = BudgetEvent::factory()->for($event, 'event')->create([
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $rejected = BudgetEvent::factory()->for($event, 'event')->create([
            'anggaran' => 5_000_000,
            'status_budget' => BudgetEventStatus::Ditolak,
        ]);

        $summary = BudgetSummary::ofEvent($event);

        // The refused money is not in the plan.
        $this->assertSame(10_000_000, $summary->anggaran);

        // No rejection note was provided, so the field stays null.
        $this->assertNull($rejected->catatan_penolakan);

        // The line itself still shows what it asked for.
        $this->assertSame(10_000_000, BudgetSummary::ofBudget($approved)->anggaran);
        $this->assertSame(5_000_000, BudgetSummary::ofBudget($rejected)->anggaran);
    }

    public function test_a_rejected_line_preserves_its_rejection_note(): void
    {
        $event = Event::factory()->create();

        $note = 'Anggaran tidak sesuai dengan kebutuhan event.';

        $rejected = BudgetEvent::factory()->for($event, 'event')->create([
            'anggaran' => 5_000_000,
            'status_budget' => BudgetEventStatus::Ditolak,
            'catatan_penolakan' => $note,
        ]);

        $this->assertSame($note, $rejected->catatan_penolakan);
    }

    public function test_the_summary_of_query_agrees_with_the_summary_of_an_event(): void
    {
        $event = Event::factory()->create();
        $otherEvent = Event::factory()->create();

        BudgetEvent::factory()->for($event, 'event')->create(['anggaran' => 2_000_000]);
        $spent = BudgetEvent::factory()->for($event, 'event')->create(['anggaran' => 5_000_000]);
        Pengeluaran::factory()->for($spent, 'budgetEvent')->create(['jumlah' => 1_250_000]);

        // Another event's line is outside the query, so it is outside the
        // totals too.
        BudgetEvent::factory()->for($otherEvent, 'event')->create(['anggaran' => 9_000_000]);

        $byEvent = BudgetSummary::ofEvent($event);
        $byQuery = BudgetSummary::ofQuery(BudgetEvent::query()->where('event_id', $event->id));

        $this->assertSame($byEvent->anggaran, $byQuery->anggaran);
        $this->assertSame($byEvent->realisasi, $byQuery->realisasi);

        $this->assertSame(7_000_000, $byQuery->anggaran);
        $this->assertSame(1_250_000, $byQuery->realisasi);
    }

    public function test_of_query_is_not_confused_by_a_caller_select(): void
    {
        $event = Event::factory()->create();

        $budget = BudgetEvent::factory()->for($event, 'event')->create(['anggaran' => 5_000_000]);
        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 2_000_000]);

        // A caller who has already selected a non-id column must still get
        // the correct realization sum — the subquery must use its own `id`,
        // not whatever the caller's select happened to pick.
        $query = BudgetEvent::query()
            ->where('event_id', $event->id)
            ->select('anggaran');

        $summary = BudgetSummary::ofQuery($query);

        $this->assertSame(5_000_000, $summary->anggaran);
        $this->assertSame(2_000_000, $summary->realisasi);
    }
}
