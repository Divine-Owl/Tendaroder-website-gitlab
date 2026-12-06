<?php

namespace Tests\Feature\Budget;

use App\Enums\BudgetEventStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The budget register's writes — the add plan and the expense of one line
 * (concept/07-budgeting.md:26-36, concept/pages/budgeting.md:20-41).
 *
 * Every write lands the line in `Menunggu Persetujuan`, whatever the payload
 * claims, and every mutation and its audit row commit together or not at all:
 * a line that was never audited is exactly what the log exists to prevent.
 * Every write audits a `budget` entity keyed by the line it touches — the
 * closed vocabulary has no `pengeluaran` entity, so an expense is `buat` on
 * `budget`.
 */
class BudgetPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The ledger records neither a future expense nor a future event
        // day, so the fixtures sit on a known side of "today": the date a
        // budget line's expense carry is never ahead of it.
        $this->travelTo(Carbon::parse('2026-11-15 09:00:00'));
    }

    public function test_a_budget_plan_can_be_created(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $response = $this->actingAs($manager)->post(route('budgets.store'), [
            'event_id' => (string) $event->id,
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => '10000000',
            'keterangan' => 'Sewa tenda untuk seminar.',
        ]);

        $response->assertRedirect(route('budgets.index'));
        $response->assertSessionHasNoErrors();

        $budget = BudgetEvent::query()->sole();

        $this->assertSame($event->id, $budget->event_id);
        $this->assertSame('Penyewaan Tenda', $budget->nama_anggaran);
        $this->assertSame('Penyewaan', $budget->kategori_biaya);
        $this->assertSame(10_000_000, $budget->anggaran);
        $this->assertSame('Sewa tenda untuk seminar.', $budget->keterangan);
        $this->assertSame(BudgetEventStatus::MenungguPersetujuan, $budget->status_budget);
        $this->assertNull($budget->catatan_penolakan);

        // One creation row, on the closed vocabulary's `budget` entity and
        // keyed by the line's id: no before state, the six facts after.
        $log = AuditLog::query()->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame('buat', $log->action);
        $this->assertSame('budget', $log->entity);
        $this->assertSame($budget->id, $log->entity_id);
        $this->assertNull($log->before_value, 'A creation row carries no before state.');

        $this->assertSame([
            'id_budget' => $budget->id,
            'id_event' => $event->id,
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'keterangan' => 'Sewa tenda untuk seminar.',
            'status_budget' => BudgetEventStatus::MenungguPersetujuan->value,
            'catatan_penolakan' => null,
        ], $log->after_value);
    }

    public function test_an_expense_can_be_recorded(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        // Another line takes the first id, so the budget line's id and the
        // expenditure's id cannot coincide: the audit row's key is pinned by
        // that difference, not by two counters happening to agree.
        BudgetEvent::factory()->create();

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $response = $this->actingAs($manager)->post(route('budgets.pengeluaran.store', $budget), [
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => '8500000',
            'keterangan' => 'Pembayaran sewa tenda.',
        ]);

        // The mutation returns to the event's Anggaran tab, where the ledger
        // and the trailer show the change.
        $response->assertRedirect(route('events.show', ['event' => $event->id, 'tab' => 'anggaran']));
        $response->assertSessionHasNoErrors();

        // The row hangs off the route's line: the parent is carried by the
        // route and never chosen by the payload.
        $pengeluaran = Pengeluaran::query()->sole();

        $this->assertSame($budget->id, $pengeluaran->budget_event_id);
        $this->assertSame('2026-11-12', $pengeluaran->tanggal_pengeluaran->toDateString());
        $this->assertSame(8_500_000, $pengeluaran->jumlah);
        $this->assertSame('Pembayaran sewa tenda.', $pengeluaran->keterangan);

        // One creation row, on the closed vocabulary's `budget` entity and
        // keyed by the budget line — not by the expense, which has no
        // entity of its own.
        $log = AuditLog::query()->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame('buat', $log->action);
        $this->assertSame('budget', $log->entity);
        $this->assertSame($budget->id, $log->entity_id);
        $this->assertNull($log->before_value, 'A creation row carries no before state.');

        $this->assertSame([
            'id_pengeluaran' => $pengeluaran->id,
            'id_budget' => $budget->id,
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => 8_500_000,
            'keterangan' => 'Pembayaran sewa tenda.',
        ], $log->after_value);
    }

    public function test_an_expense_requires_the_date(): void
    {
        $manager = $this->manager();
        $budget = BudgetEvent::factory()->create();

        $response = $this->actingAs($manager)->post(route('budgets.pengeluaran.store', $budget), [
            'jumlah' => '1000000',
            'keterangan' => 'Pembayaran sewa tenda.',
        ]);

        $response->assertRedirect(route('budgets.pengeluaran.create', $budget));
        $response->assertSessionHasErrors(['tanggal_pengeluaran' => 'Tanggal pengeluaran wajib diisi']);

        $this->assertDatabaseCount('pengeluaran', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_an_expense_requires_a_whole_rupiah_amount(): void
    {
        $manager = $this->manager();
        $budget = BudgetEvent::factory()->create();

        $response = $this->actingAs($manager)->post(route('budgets.pengeluaran.store', $budget), [
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => '1.500.000,50',
            'keterangan' => 'Pembayaran sewa tenda.',
        ]);

        $response->assertRedirect(route('budgets.pengeluaran.create', $budget));
        $response->assertSessionHasErrors(['jumlah' => 'Jumlah harus berupa angka rupiah bulat']);

        $this->assertDatabaseCount('pengeluaran', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_an_expense_may_be_zero(): void
    {
        $manager = $this->manager();
        $budget = BudgetEvent::factory()->create();

        $response = $this->actingAs($manager)->post(route('budgets.pengeluaran.store', $budget), [
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => '0',
            'keterangan' => 'Donasi dari sponsor.',
        ]);

        $response->assertRedirect();

        $pengeluaran = Pengeluaran::query()->sole();

        $this->assertSame(0, $pengeluaran->jumlah);
        $this->assertSame(0, $budget->refresh()->realisasi());
    }

    public function test_the_budget_register_is_refused_without_the_module(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => true],
            ],
        ]);

        $budget = BudgetEvent::factory()->create();

        $this->actingAs($staff)->post(route('budgets.store'))->assertForbidden();
        $this->actingAs($staff)->post(route('budgets.pengeluaran.store', $budget))->assertForbidden();
    }

    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }
}
