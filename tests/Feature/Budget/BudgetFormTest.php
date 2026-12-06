<?php

namespace Tests\Feature\Budget;

use App\Enums\BudgetEventStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event as EventFacade;
use RuntimeException;
use Tests\TestCase;

/**
 * The budget write path — the add/edit form, the status a save lands in and
 * the audit row every mutation writes (concept/pages/budgeting.md:20-30,
 * concept/07-budgeting.md:38-45, :57-65).
 *
 * Every save lands the line in `Menunggu Persetujuan`, whatever the payload
 * claims, and every mutation and its audit row commit together. A read-only
 * account gets 403 on the screens and on the POST routes alike: a hidden
 * control is never the authority.
 */
class BudgetFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The suite defaults to the `array` session driver. The bilingual
        // error assertions read the flashed failure keys back on a later
        // request, so the tests run the driver `.env` uses as well.
        config(['session.driver' => 'database']);
    }

    public function test_a_budget_can_be_created_and_lands_in_pending_approval(): void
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

        // The house redirects silently: no flash message, no confirmation
        // screen — the updated register is the confirmation.
        $response->assertRedirect(route('budgets.index'));
        $response->assertSessionHasNoErrors();

        $budget = BudgetEvent::query()->sole();

        $this->assertSame($event->id, $budget->event_id);
        $this->assertSame('Penyewaan Tenda', $budget->nama_anggaran);
        $this->assertSame('Penyewaan', $budget->kategori_biaya);
        $this->assertSame(10_000_000, $budget->anggaran);
        $this->assertSame('Sewa tenda untuk seminar.', $budget->keterangan);

        // A new line always awaits the Owner (concept/07-budgeting.md:59).
        $this->assertSame(BudgetEventStatus::MenungguPersetujuan, $budget->status_budget);
        $this->assertNull($budget->catatan_penolakan);

        // The redirect follows: the register shows the new line.
        $register = $this->actingAs($manager)->get(route('budgets.index'));

        $register->assertOk();

        $this->assertStringContainsString(
            'Penyewaan Tenda',
            $register->getContent(),
            'The register does not show the created line.',
        );

        // One creation row, on the closed vocabulary's `budget` entity.
        $log = AuditLog::query()->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame('buat', $log->action);
        $this->assertSame('budget', $log->entity);
        $this->assertSame($budget->id, $log->entity_id);

        // A creation has no before state at all.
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

    public function test_a_crafted_status_is_ignored_on_creation(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create();

        $this->actingAs($manager)->post(route('budgets.store'), [
            'event_id' => (string) $event->id,
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => '10000000',
            // A crafted payload cannot start the line approved: the status is
            // forced server-side.
            'status_budget' => BudgetEventStatus::Disetujui->value,
            'catatan_penolakan' => 'Ditolak diam-diam.',
        ]);

        $budget = BudgetEvent::query()->sole();

        $this->assertSame(BudgetEventStatus::MenungguPersetujuan, $budget->status_budget);
        $this->assertNull($budget->catatan_penolakan, 'A crafted payload carried a rejection note onto a new line.');

        // The audit row says the same: the payload proves what was stored.
        $log = AuditLog::query()->sole();

        $this->assertSame(
            BudgetEventStatus::MenungguPersetujuan->value,
            $log->after_value['status_budget'] ?? null,
            'The audit row does not show the pending status.',
        );
    }

    public function test_the_event_is_required_and_must_be_live(): void
    {
        $manager = $this->manager();

        $response = $this->actingAs($manager)->post(route('budgets.store'), [
            'event_id' => '',
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => '10000000',
        ]);

        $response->assertRedirect(route('budgets.create'));
        $response->assertSessionHasErrors(['event_id' => 'Event wajib dipilih']);

        $this->assertDatabaseCount('budget_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        // The refusal is shown inline, in both languages.
        $this->withSessionCookie()
            ->get(route('budgets.create'))
            ->assertOk()
            ->assertSeeInOrder(['Event wajib dipilih', 'The event is required']);

        // A soft-deleted event is not a live event: its day can never be
        // opened, so a line may not hang off it. The plain `exists` rule
        // reads the table directly and would accept it.
        $deleted = Event::factory()->create();
        $deleted->delete();

        $refused = $this->actingAs($manager)->post(route('budgets.store'), [
            'event_id' => (string) $deleted->id,
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => '10000000',
        ]);

        $refused->assertRedirect(route('budgets.create'));
        $refused->assertSessionHasErrors(['event_id' => 'Event tidak ditemukan']);

        $this->assertDatabaseCount('budget_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->withSessionCookie()
            ->get(route('budgets.create'))
            ->assertOk()
            ->assertSeeInOrder(['Event tidak ditemukan', 'The event was not found']);
    }

    public function test_the_name_and_the_category_are_required(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create();

        $response = $this->actingAs($manager)->post(route('budgets.store'), [
            'event_id' => (string) $event->id,
            'nama_anggaran' => '',
            'kategori_biaya' => '',
            'anggaran' => '10000000',
        ]);

        $response->assertRedirect(route('budgets.create'));
        $response->assertSessionHasErrors([
            'nama_anggaran' => 'Nama anggaran wajib diisi',
            'kategori_biaya' => 'Kategori biaya wajib diisi',
        ]);

        $this->assertDatabaseCount('budget_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        $page = $this->withSessionCookie()->get(route('budgets.create'));

        $page->assertOk();
        $page->assertSeeInOrder([
            'Nama anggaran wajib diisi',
            'The budget name is required',
            'Kategori biaya wajib diisi',
            'The cost category is required',
        ]);
    }

    public function test_the_amount_must_be_a_non_negative_integer(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create();

        // A negative amount is not a rupiah amount, and a decimal is not a
        // whole rupiah either.
        $negative = $this->actingAs($manager)->post(route('budgets.store'), $this->payload($event, ['anggaran' => '-1']));

        $negative->assertRedirect(route('budgets.create'));
        $negative->assertSessionHasErrors(['anggaran' => 'Jumlah anggaran tidak boleh negatif']);

        $decimal = $this->actingAs($manager)->post(route('budgets.store'), $this->payload($event, ['anggaran' => '12,5']));

        $decimal->assertRedirect(route('budgets.create'));
        $decimal->assertSessionHasErrors(['anggaran' => 'Jumlah anggaran harus berupa angka rupiah bulat']);

        $this->assertDatabaseCount('budget_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        // Zero is legitimate: a sponsored line costs nothing.
        $accepted = $this->actingAs($manager)->post(route('budgets.store'), $this->payload($event, ['anggaran' => '0']));

        $accepted->assertRedirect(route('budgets.index'));
        $accepted->assertSessionHasNoErrors();

        $this->assertSame(0, BudgetEvent::query()->sole()->anggaran);
    }

    public function test_the_notes_are_capped(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create();

        $refused = $this->actingAs($manager)->post(route('budgets.store'), $this->payload($event, [
            'keterangan' => str_repeat('a', 1001),
        ]));

        $refused->assertRedirect(route('budgets.create'));
        $refused->assertSessionHasErrors(['keterangan' => 'Keterangan maksimal 1.000 karakter']);

        $this->assertDatabaseCount('budget_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->withSessionCookie()
            ->get(route('budgets.create'))
            ->assertOk()
            ->assertSeeInOrder(['Keterangan maksimal 1.000 karakter', 'The notes may be at most 1,000 characters']);

        $accepted = $this->actingAs($manager)->post(route('budgets.store'), $this->payload($event, [
            'keterangan' => str_repeat('a', 1000),
        ]));

        $accepted->assertRedirect(route('budgets.index'));
        $accepted->assertSessionHasNoErrors();

        $this->assertSame(1000, mb_strlen((string) BudgetEvent::query()->sole()->keterangan));
    }

    public function test_a_budget_can_be_edited_and_returns_to_pending(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'keterangan' => 'Sewa tenda lama.',
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        // The edit screen seeds the line's own event.
        $form = $this->actingAs($manager)->get(route('budgets.edit', $budget));

        $form->assertOk();

        $this->assertStringContainsString(
            'value="'.$event->id.'" selected',
            $this->html($form->getContent()),
            'The edit screen does not seed the line\'s own event.',
        );

        $response = $this->actingAs($manager)->post(route('budgets.update', $budget), [
            'event_id' => (string) $event->id,
            'nama_anggaran' => 'Penyewaan Tenda Utama',
            'kategori_biaya' => 'Sewa',
            'anggaran' => '12000000',
            'keterangan' => 'Sewa tenda untuk seminar.',
        ]);

        $response->assertRedirect(route('budgets.index'));
        $response->assertSessionHasNoErrors();

        $budget->refresh();

        $this->assertSame('Penyewaan Tenda Utama', $budget->nama_anggaran);
        $this->assertSame('Sewa', $budget->kategori_biaya);
        $this->assertSame(12_000_000, $budget->anggaran);

        // An edited line returns to the Owner, whatever its status was
        // (concept/07-budgeting.md:59).
        $this->assertSame(BudgetEventStatus::MenungguPersetujuan, $budget->status_budget);

        // One edit row, carrying the real before state and the new one.
        $log = AuditLog::query()->sole();

        $this->assertSame('ubah', $log->action);
        $this->assertSame('budget', $log->entity);
        $this->assertSame($budget->id, $log->entity_id);

        $this->assertSame([
            'id_budget' => $budget->id,
            'id_event' => $event->id,
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'keterangan' => 'Sewa tenda lama.',
            'status_budget' => BudgetEventStatus::Disetujui->value,
            'catatan_penolakan' => null,
        ], $log->before_value);

        $this->assertSame([
            'id_budget' => $budget->id,
            'id_event' => $event->id,
            'nama_anggaran' => 'Penyewaan Tenda Utama',
            'kategori_biaya' => 'Sewa',
            'anggaran' => 12_000_000,
            'keterangan' => 'Sewa tenda untuk seminar.',
            'status_budget' => BudgetEventStatus::MenungguPersetujuan->value,
            'catatan_penolakan' => null,
        ], $log->after_value);
    }

    public function test_the_edit_clears_the_rejection_reason(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create();

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Konsumsi',
            'kategori_biaya' => 'Konsumsi',
            'anggaran' => 2_000_000,
            'status_budget' => BudgetEventStatus::Ditolak,
            'catatan_penolakan' => 'Anggaran tidak sesuai dengan kebutuhan event.',
        ]);

        $response = $this->actingAs($manager)->post(route('budgets.update', $budget), [
            'event_id' => (string) $event->id,
            'nama_anggaran' => 'Konsumsi',
            'kategori_biaya' => 'Konsumsi',
            'anggaran' => '2500000',
            'keterangan' => '',
        ]);

        $response->assertRedirect(route('budgets.index'));
        $response->assertSessionHasNoErrors();

        $budget->refresh();

        $this->assertNull($budget->catatan_penolakan, 'The rejection reason survived the edit.');
        $this->assertSame(BudgetEventStatus::MenungguPersetujuan, $budget->status_budget);

        // The audit row shows the transition: the reason is gone and the
        // line awaits the Owner again.
        $log = AuditLog::query()->sole();

        $this->assertSame('ubah', $log->action);
        $this->assertSame(
            'Anggaran tidak sesuai dengan kebutuhan event.',
            $log->before_value['catatan_penolakan'] ?? null,
            'The audit row does not carry the rejection reason.',
        );
        $this->assertSame(
            BudgetEventStatus::Ditolak->value,
            $log->before_value['status_budget'] ?? null,
            'The audit row does not carry the rejected status.',
        );
        $this->assertNull($log->after_value['catatan_penolakan'] ?? null, 'The audit row still carries the rejection reason.');
        $this->assertSame(
            BudgetEventStatus::MenungguPersetujuan->value,
            $log->after_value['status_budget'] ?? null,
            'The audit row does not show the pending status.',
        );
    }

    public function test_a_budget_can_be_deleted(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'keterangan' => 'Sewa tenda untuk seminar.',
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $response = $this->actingAs($manager)->post(route('budgets.destroy', $budget));

        $response->assertRedirect(route('budgets.index'));
        $response->assertSessionHasNoErrors();

        // The line is gone from the register.
        $register = $this->actingAs($manager)->get(route('budgets.index'));

        $register->assertOk();

        $this->assertFalse(
            str_contains($register->getContent(), 'Penyewaan Tenda'),
            'The deleted line is still on the register.',
        );

        // The row itself survives, so the ledger and the audit trail keep
        // their referent.
        $this->assertNull(BudgetEvent::find($budget->id));
        $this->assertNotNull(BudgetEvent::withTrashed()->find($budget->id));

        // One deactivation row, carrying the real before state and no after.
        $log = AuditLog::query()->sole();

        $this->assertSame('hapus', $log->action);
        $this->assertSame('budget', $log->entity);
        $this->assertSame($budget->id, $log->entity_id);

        $this->assertSame([
            'id_budget' => $budget->id,
            'id_event' => $event->id,
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'keterangan' => 'Sewa tenda untuk seminar.',
            'status_budget' => BudgetEventStatus::Disetujui->value,
            'catatan_penolakan' => null,
        ], $log->before_value);

        $this->assertNull($log->after_value, 'A deactivation row carries no after state.');
    }

    public function test_a_read_only_role_cannot_mutate_a_budget(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $event = Event::factory()->create();

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        // The screens and the POST routes alike: a hidden control is never
        // the authority.
        $this->actingAs($owner)->get(route('budgets.create'))->assertForbidden();
        $this->actingAs($owner)->get(route('budgets.edit', $budget))->assertForbidden();

        $this->actingAs($owner)->post(route('budgets.store'), [
            'event_id' => (string) $event->id,
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => '10000000',
        ])->assertForbidden();

        $this->actingAs($owner)->post(route('budgets.update', $budget), [
            'event_id' => (string) $event->id,
            'nama_anggaran' => 'Penyewaan Tenda Utama',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => '12000000',
        ])->assertForbidden();

        $this->actingAs($owner)->post(route('budgets.destroy', $budget))->assertForbidden();

        // Nothing changed and nothing was audited.
        $budget->refresh();

        $this->assertSame('Penyewaan Tenda', $budget->nama_anggaran);
        $this->assertSame(10_000_000, $budget->anggaran);
        $this->assertSame(BudgetEventStatus::Disetujui, $budget->status_budget);
        $this->assertNull($budget->deleted_at, 'A read-only account deactivated the line.');

        $this->assertDatabaseCount('budget_events', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_crafted_budget_id_is_not_found(): void
    {
        $manager = $this->manager();

        $this->actingAs($manager)
            ->get(route('budgets.edit', 999999))
            ->assertNotFound();

        $this->actingAs($manager)
            ->post(route('budgets.update', 999999), [
                'event_id' => '1',
                'nama_anggaran' => 'Penyewaan Tenda',
                'kategori_biaya' => 'Penyewaan',
                'anggaran' => '10000000',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('budget_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_creation_is_rolled_back_when_the_audit_write_fails(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create();

        $eventName = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the budget row has been written.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($manager)->post(route('budgets.store'), $this->payload($event));

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            EventFacade::forget($eventName);
        }

        // The line and its audit row commit together or not at all: a line
        // that was never audited is exactly what the audit log exists to
        // prevent.
        $this->assertDatabaseCount('budget_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_form_seeds_the_event_from_the_query_string(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $deleted = Event::factory()->create();
        $deleted->delete();

        $response = $this->actingAs($manager)->get(route('budgets.create', ['event' => $event->id]));

        $response->assertOk();

        $this->assertStringContainsString(
            'value="'.$event->id.'" selected',
            $this->html($response->getContent()),
            'The form does not seed the event from the query string.',
        );

        // A deleted event is not a live event: it seeds nothing.
        $withDeleted = $this->actingAs($manager)->get(route('budgets.create', ['event' => $deleted->id]));

        $withDeleted->assertOk();

        $this->assertFalse(
            str_contains($this->html($withDeleted->getContent()), 'value="'.$deleted->id.'" selected'),
            'A deleted event seeded the form.',
        );

        // And neither does an id that does not exist.
        $withMissing = $this->actingAs($manager)->get(route('budgets.create', ['event' => 999999]));

        $withMissing->assertOk();

        $this->assertFalse(
            str_contains($this->html($withMissing->getContent()), 'value="999999" selected'),
            'An unknown event id seeded the form.',
        );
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
     * A create payload, as the browser submits it, with the given overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Event $event, array $overrides = []): array
    {
        return array_merge([
            'event_id' => (string) $event->id,
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => '10000000',
            'keterangan' => 'Sewa tenda untuk seminar.',
        ], $overrides);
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
}
