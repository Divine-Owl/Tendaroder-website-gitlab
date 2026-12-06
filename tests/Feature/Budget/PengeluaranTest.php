<?php

namespace Tests\Feature\Budget;

use App\Enums\BudgetEventStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event as EventFacade;
use RuntimeException;
use Tests\TestCase;

/**
 * The expenditure CRUD — the form, the three writes and the audit row each
 * one carries (concept/pages/budgeting.md:32-41, concept/07-budgeting.md:47-56).
 *
 * An expenditure is a resource of exactly one budget line: the routes nest
 * it, and an expense of another line is a resource that does not exist, so it
 * is 404 rather than a silent edit of the wrong row. Every write and its
 * audit row commit together, and the audit row is keyed by the budget line —
 * the closed vocabulary has no `pengeluaran` entity — with the expense named
 * in the payload.
 */
class PengeluaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The suite defaults to the `array` session driver. The bilingual
        // error assertions read the flashed failure keys back on a later
        // request, so the tests run the driver `.env` uses as well.
        config(['session.driver' => 'database']);

        // A frozen clock makes the dates exact rather than a race against the
        // calendar: an expenditure may not be dated in the future, so the
        // fixtures have to sit on a known side of "today".
        $this->travelTo(Carbon::parse('2026-11-20 09:00:00'));
    }

    public function test_an_expense_can_be_recorded_and_moves_the_figures(): void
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
            'jumlah' => '1500000',
            'keterangan' => 'Pembayaran sewa tenda.',
        ]);

        // The mutation returns to the tab, where the ledger and the trailer
        // show the change.
        $response->assertRedirect(route('events.show', ['event' => $event->id, 'tab' => 'anggaran']));
        $response->assertSessionHasNoErrors();

        // The row hangs off the route's line: the parent is carried by the
        // route and never chosen by the payload.
        $pengeluaran = Pengeluaran::query()->sole();

        $this->assertSame($budget->id, $pengeluaran->budget_event_id);
        $this->assertSame('2026-11-12', $pengeluaran->tanggal_pengeluaran->toDateString());
        $this->assertSame(1_500_000, $pengeluaran->jumlah);
        $this->assertSame('Pembayaran sewa tenda.', $pengeluaran->keterangan);

        // One creation row, on the closed vocabulary's `budget` entity and
        // keyed by the budget line — not by the expense.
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
            'jumlah' => 1_500_000,
            'keterangan' => 'Pembayaran sewa tenda.',
        ], $log->after_value);

        // The figures move: Rp10.000.000 budgeted, Rp1.500.000 spent, so
        // Rp8.500.000 remains and the usage is 15%.
        $tab = $this->actingAs($manager)->get(route('events.show', [
            'event' => $event->id,
            'tab' => 'anggaran',
        ]));

        $tab->assertOk();

        $trailer = $this->trailerFor($this->html($tab->getContent()));

        $this->assertTrue($trailer !== '', 'The tab has no trailer.');
        $this->assertStringContainsString('Rp8.500.000', $trailer, 'The trailer did not move the remaining amount.');
        $this->assertStringContainsString('15%', $trailer, 'The trailer did not move the percentage.');
    }

    public function test_the_expense_form_names_the_line_and_offers_no_select(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $response = $this->actingAs($manager)->get(route('budgets.pengeluaran.create', $budget));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The screen names the line the visitor came from.
        $this->assertStringContainsString('Seminar Teknologi', $html, 'The form does not name the event.');
        $this->assertStringContainsString('Penyewaan Tenda', $html, 'The form does not name the budget line.');
        $this->assertStringContainsString('Rp10.000.000', $html, 'The form does not show the line\'s amount.');

        // And the line is carried, not chosen: there is no select and no
        // parent input, so a crafted payload cannot move the expense onto
        // another line.
        $this->assertFalse(str_contains($html, '<select'), 'The form offers a select.');
        $this->assertFalse(str_contains($html, 'budget_event_id'), 'The form offers a parent input.');
    }

    public function test_the_date_is_required_and_may_not_be_in_the_future(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $missing = $this->actingAs($manager)->post(route('budgets.pengeluaran.store', $budget), [
            'tanggal_pengeluaran' => '',
            'jumlah' => '1000000',
        ]);

        $missing->assertRedirect(route('budgets.pengeluaran.create', $budget));
        $missing->assertSessionHasErrors(['tanggal_pengeluaran' => 'Tanggal pengeluaran wajib diisi']);

        // The refusal is shown inline, in both languages.
        $this->withSessionCookie()
            ->get(route('budgets.pengeluaran.create', $budget))
            ->assertOk()
            ->assertSeeInOrder([
                'Tanggal pengeluaran wajib diisi',
                'The expenditure date is required',
            ]);

        // A date in the future is refused too: the ledger records what was
        // spent, not what is planned.
        $future = $this->actingAs($manager)->post(route('budgets.pengeluaran.store', $budget), [
            'tanggal_pengeluaran' => now()->addDay()->toDateString(),
            'jumlah' => '1000000',
        ]);

        $future->assertRedirect(route('budgets.pengeluaran.create', $budget));
        $future->assertSessionHasErrors([
            'tanggal_pengeluaran' => 'Tanggal pengeluaran tidak boleh di masa depan',
        ]);

        $this->withSessionCookie()
            ->get(route('budgets.pengeluaran.create', $budget))
            ->assertOk()
            ->assertSeeInOrder([
                'Tanggal pengeluaran tidak boleh di masa depan',
                'The expenditure date may not be in the future',
            ]);

        // Nothing was written and nothing was audited.
        $this->assertDatabaseCount('pengeluaran', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_amount_must_be_a_non_negative_integer(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $negative = $this->actingAs($manager)->post(route('budgets.pengeluaran.store', $budget), [
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => '-1',
        ]);

        $negative->assertRedirect(route('budgets.pengeluaran.create', $budget));
        $negative->assertSessionHasErrors(['jumlah' => 'Jumlah tidak boleh negatif']);

        $decimal = $this->actingAs($manager)->post(route('budgets.pengeluaran.store', $budget), [
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => '12,5',
        ]);

        $decimal->assertRedirect(route('budgets.pengeluaran.create', $budget));
        $decimal->assertSessionHasErrors(['jumlah' => 'Jumlah harus berupa angka rupiah bulat']);

        $this->assertDatabaseCount('pengeluaran', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        // Zero is legitimate: a donated item costs nothing.
        $accepted = $this->actingAs($manager)->post(route('budgets.pengeluaran.store', $budget), [
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => '0',
        ]);

        $accepted->assertRedirect(route('events.show', ['event' => $event->id, 'tab' => 'anggaran']));
        $accepted->assertSessionHasNoErrors();

        $this->assertSame(0, Pengeluaran::query()->sole()->jumlah);
    }

    public function test_an_expense_can_be_edited(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        // Another line takes the first id, so the budget line's id and the
        // expenditure's id cannot coincide.
        BudgetEvent::factory()->create();

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $pengeluaran = Pengeluaran::factory()->for($budget, 'budgetEvent')->create([
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => 1_500_000,
            'keterangan' => 'Pembayaran sewa tenda.',
        ]);

        $response = $this->actingAs($manager)->post(route('budgets.pengeluaran.update', [$budget, $pengeluaran]), [
            'tanggal_pengeluaran' => '2026-11-20',
            'jumlah' => '2000000',
            'keterangan' => 'Pembayaran dikoreksi.',
        ]);

        $response->assertRedirect(route('events.show', ['event' => $event->id, 'tab' => 'anggaran']));
        $response->assertSessionHasNoErrors();

        $pengeluaran->refresh();

        $this->assertSame('2026-11-20', $pengeluaran->tanggal_pengeluaran->toDateString());
        $this->assertSame(2_000_000, $pengeluaran->jumlah);
        $this->assertSame('Pembayaran dikoreksi.', $pengeluaran->keterangan);

        // One edit row, carrying the real before state and the new one, and
        // keyed by the budget line.
        $log = AuditLog::query()->sole();

        $this->assertSame('ubah', $log->action);
        $this->assertSame('budget', $log->entity);
        $this->assertSame($budget->id, $log->entity_id);

        $this->assertSame([
            'id_pengeluaran' => $pengeluaran->id,
            'id_budget' => $budget->id,
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => 1_500_000,
            'keterangan' => 'Pembayaran sewa tenda.',
        ], $log->before_value);

        $this->assertSame([
            'id_pengeluaran' => $pengeluaran->id,
            'id_budget' => $budget->id,
            'tanggal_pengeluaran' => '2026-11-20',
            'jumlah' => 2_000_000,
            'keterangan' => 'Pembayaran dikoreksi.',
        ], $log->after_value);
    }

    public function test_an_expense_can_be_deactivated(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        // Another line takes the first id, so the budget line's id and the
        // expenditure's id cannot coincide.
        BudgetEvent::factory()->create();

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $pengeluaran = Pengeluaran::factory()->for($budget, 'budgetEvent')->create([
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => 1_500_000,
            'keterangan' => 'Pembayaran sewa tenda.',
        ]);

        $response = $this->actingAs($manager)->post(route('budgets.pengeluaran.destroy', [$budget, $pengeluaran]));

        $response->assertRedirect(route('events.show', ['event' => $event->id, 'tab' => 'anggaran']));
        $response->assertSessionHasNoErrors();

        // The row itself survives, so the ledger and the audit trail keep
        // their referent.
        $this->assertNull(Pengeluaran::find($pengeluaran->id));
        $this->assertNotNull(Pengeluaran::withTrashed()->find($pengeluaran->id));

        // One deactivation row, carrying the real before state and no after.
        $log = AuditLog::query()->sole();

        $this->assertSame('hapus', $log->action);
        $this->assertSame('budget', $log->entity);
        $this->assertSame($budget->id, $log->entity_id);

        $this->assertSame([
            'id_pengeluaran' => $pengeluaran->id,
            'id_budget' => $budget->id,
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => 1_500_000,
            'keterangan' => 'Pembayaran sewa tenda.',
        ], $log->before_value);

        $this->assertNull($log->after_value, 'A deactivation row carries no after state.');

        // The line's realisation drops by the amount, so the trailer moves.
        $tab = $this->actingAs($manager)->get(route('events.show', [
            'event' => $event->id,
            'tab' => 'anggaran',
        ]));

        $tab->assertOk();

        $html = $this->html($tab->getContent());
        $line = $this->lineFor($html, 'Penyewaan Tenda');

        $this->assertTrue($line !== '', 'The ledger has no block for the line.');
        $this->assertFalse(
            str_contains($line, 'Rp1.500.000'),
            'The deactivated expense is still on the ledger.',
        );
        $this->assertStringContainsString('Rp0', $line, 'The line did not drop its realisation.');

        $trailer = $this->trailerFor($html);

        $this->assertTrue($trailer !== '', 'The tab has no trailer.');
        $this->assertStringContainsString('Rp10.000.000', $trailer, 'The trailer lost the remaining amount.');
        $this->assertStringContainsString('0%', $trailer, 'The trailer did not drop the percentage.');
    }

    public function test_an_expense_of_another_budget_is_refused_with_404(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $other = Event::factory()->create(['nama_event' => 'Pameran Produk']);

        $otherBudget = BudgetEvent::factory()->for($other, 'event')->create([
            'nama_anggaran' => 'Dekorasi Pameran',
            'anggaran' => 7_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $otherExpense = Pengeluaran::factory()->for($otherBudget, 'budgetEvent')->create([
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => 1_500_000,
            'keterangan' => 'Pembayaran dekorasi.',
        ]);

        // The pair is the resource: an expense of another line does not exist
        // inside this parent.
        $this->actingAs($manager)
            ->get(route('budgets.pengeluaran.edit', [$budget, $otherExpense]))
            ->assertNotFound();

        $this->actingAs($manager)
            ->post(route('budgets.pengeluaran.update', [$budget, $otherExpense]), [
                'tanggal_pengeluaran' => '2026-11-20',
                'jumlah' => '2000000',
                'keterangan' => 'Pembayaran dikoreksi.',
            ])
            ->assertNotFound();

        $this->actingAs($manager)
            ->post(route('budgets.pengeluaran.destroy', [$budget, $otherExpense]))
            ->assertNotFound();

        // Nothing changed and nothing was audited.
        $otherExpense->refresh();

        $this->assertSame('2026-11-12', $otherExpense->tanggal_pengeluaran->toDateString());
        $this->assertSame(1_500_000, $otherExpense->jumlah);
        $this->assertNull($otherExpense->deleted_at, 'A crafted pair deactivated another line\'s expense.');

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_deactivated_budget_cannot_receive_an_expense(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $budget->delete();

        // The implicit binding excludes the soft-deleted row, so a
        // deactivated line is a resource that does not exist.
        $this->actingAs($manager)
            ->get(route('budgets.pengeluaran.create', $budget))
            ->assertNotFound();

        $this->actingAs($manager)
            ->post(route('budgets.pengeluaran.store', $budget), [
                'tanggal_pengeluaran' => '2026-11-12',
                'jumlah' => '1000000',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('pengeluaran', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_read_only_role_cannot_mutate_an_expense(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $pengeluaran = Pengeluaran::factory()->for($budget, 'budgetEvent')->create([
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => 1_500_000,
            'keterangan' => 'Pembayaran sewa tenda.',
        ]);

        // The screens and the POST routes alike: a hidden control is never
        // the authority.
        $this->actingAs($owner)->get(route('budgets.pengeluaran.create', $budget))->assertForbidden();
        $this->actingAs($owner)->get(route('budgets.pengeluaran.edit', [$budget, $pengeluaran]))->assertForbidden();

        $this->actingAs($owner)->post(route('budgets.pengeluaran.store', $budget), [
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => '1000000',
        ])->assertForbidden();

        $this->actingAs($owner)->post(route('budgets.pengeluaran.update', [$budget, $pengeluaran]), [
            'tanggal_pengeluaran' => '2026-11-20',
            'jumlah' => '2000000',
        ])->assertForbidden();

        $this->actingAs($owner)->post(route('budgets.pengeluaran.destroy', [$budget, $pengeluaran]))->assertForbidden();

        // Nothing changed and nothing was audited.
        $pengeluaran->refresh();

        $this->assertSame('2026-11-12', $pengeluaran->tanggal_pengeluaran->toDateString());
        $this->assertSame(1_500_000, $pengeluaran->jumlah);
        $this->assertNull($pengeluaran->deleted_at, 'A read-only account deactivated the expense.');

        $this->assertDatabaseCount('pengeluaran', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_mutation_is_rolled_back_when_the_audit_write_fails(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $eventName = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the expense row has been written.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($manager)->post(route('budgets.pengeluaran.store', $budget), [
                'tanggal_pengeluaran' => '2026-11-12',
                'jumlah' => '1000000',
            ]);

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            EventFacade::forget($eventName);
        }

        // The expense and its audit row commit together or not at all: an
        // expense that was never audited is exactly what the audit log exists
        // to prevent.
        $this->assertDatabaseCount('pengeluaran', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * A Manager — the role that holds every operational module and so the
     * baseline actor for the write path.
     */
    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    /**
     * The response body with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
    }

    /**
     * Send the current session cookie, as a browser does on every request.
     *
     * The test client never resends response cookies, so each request would
     * otherwise start a fresh session id and never read the previous
     * request's flashed failures back.
     */
    private function withSessionCookie(): static
    {
        return $this->withCookies([session()->getName() => session()->getId()]);
    }

    /**
     * The ledger block of one line, or an empty string when no block carries
     * the line's name.
     */
    private function lineFor(string $content, string $name): string
    {
        foreach (explode('<article', $content) as $block) {
            if (str_contains($block, $name)) {
                return $block;
            }
        }

        return '';
    }

    /**
     * The event's trailer: the block between the last line and the status
     * history, which is where the event's own figures live.
     */
    private function trailerFor(string $content): string
    {
        $start = strrpos($content, '</article>');
        $end = strpos($content, 'Riwayat status');

        if ($start === false || $end === false || $end < $start) {
            return '';
        }

        return substr($content, $start, $end - $start);
    }
}
