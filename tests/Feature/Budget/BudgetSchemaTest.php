<?php

namespace Tests\Feature\Budget;

use App\Enums\BudgetEventStatus;
use App\Enums\BudgetLimitStatus;
use App\Models\BudgetEvent;
use App\Models\Pengeluaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BudgetSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The columns the spec mandates for `budget_events`
     * (concept/09-data-model.md, Budget_Event), plus the two ratified
     * additions: the rejection reason and the soft delete.
     *
     * @var list<string>
     */
    private const BUDGET_COLUMNS = [
        'id',
        'event_id',
        'nama_anggaran',
        'kategori_biaya',
        'anggaran',
        'keterangan',
        'status_budget',
        'catatan_penolakan',
        'deleted_at',
        'created_at',
        'updated_at',
    ];

    /**
     * The columns the spec mandates for `pengeluaran`
     * (concept/09-data-model.md, Pengeluaran), plus the ratified soft delete.
     *
     * @var list<string>
     */
    private const PENGELUARAN_COLUMNS = [
        'id',
        'budget_event_id',
        'tanggal_pengeluaran',
        'jumlah',
        'keterangan',
        'deleted_at',
        'created_at',
        'updated_at',
    ];

    public function test_the_budget_events_table_has_the_spec_columns(): void
    {
        $columns = Schema::getColumnListing('budget_events');
        sort($columns);

        $expected = self::BUDGET_COLUMNS;
        sort($expected);

        $this->assertSame($expected, $columns);

        // `realisasi` is derived — the sum of the line's live expenses — so a
        // stored copy would be a second truth that drifts the moment an
        // expense is edited or deactivated.
        $this->assertFalse(Schema::hasColumn('budget_events', 'realisasi'));
    }

    public function test_the_pengeluaran_table_has_the_spec_columns(): void
    {
        $columns = Schema::getColumnListing('pengeluaran');
        sort($columns);

        $expected = self::PENGELUARAN_COLUMNS;
        sort($expected);

        $this->assertSame($expected, $columns);
    }

    public function test_the_budget_status_enum_holds_exactly_the_three_spec_values(): void
    {
        // The whole vocabulary, not a count or a subset: these words are what
        // is stored, so an added, lost or renamed case must fail here.
        $this->assertSame(
            ['Menunggu Persetujuan', 'Disetujui', 'Ditolak'],
            array_map(static fn (BudgetEventStatus $status): string => $status->value, BudgetEventStatus::cases()),
        );
    }

    public function test_the_limit_status_enum_holds_exactly_the_two_spec_values(): void
    {
        $this->assertSame(
            ['Dalam Batas', 'Melebihi'],
            array_map(static fn (BudgetLimitStatus $status): string => $status->value, BudgetLimitStatus::cases()),
        );
    }

    public function test_the_factories_create_valid_rows(): void
    {
        $budget = BudgetEvent::factory()->create();
        $expense = Pengeluaran::factory()->create();

        $reloadedBudget = $budget->fresh();
        $reloadedExpense = $expense->fresh();

        // The casts the screens read: an enum for the approval status, whole
        // rupiah for the money, a date for the spending day.
        $this->assertInstanceOf(BudgetEventStatus::class, $reloadedBudget->status_budget);
        $this->assertIsInt($reloadedBudget->anggaran);
        $this->assertInstanceOf(Carbon::class, $reloadedExpense->tanggal_pengeluaran);
        $this->assertIsInt($reloadedExpense->jumlah);

        // Each factory's parent is the specification's own parent, so a row
        // always hangs off a real event and a real budget line.
        $this->assertNotNull($reloadedBudget->event);
        $this->assertNotNull($reloadedExpense->budgetEvent);
    }
}
