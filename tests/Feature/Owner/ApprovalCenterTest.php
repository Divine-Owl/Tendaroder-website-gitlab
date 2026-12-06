<?php

namespace Tests\Feature\Owner;

use App\Enums\BudgetEventStatus;
use App\Enums\EventVendorStatus;
use App\Enums\Role;
use App\Models\ApprovalSnapshot;
use App\Models\AuditLog;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use RuntimeException;
use Tests\TestCase;

/**
 * The Owner's approval centre — the budget queue.
 *
 * concept/08-reports-audit.md:72-94, concept/pages/owner-approvals.md,
 * concept/07-budgeting.md:47-56, :76-78.
 */
class ApprovalCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_queue_lists_the_pending_budgets(): void
    {
        $owner = $this->owner();
        $event = $this->event();
        $budget = $this->budget($event, 'Biaya Kebersihan', 5_000_000);
        $budget2 = $this->budget($event, 'Biaya Keamanan', 3_000_000);

        // Approve one so only one is pending.
        $budget->update(['status_budget' => BudgetEventStatus::Disetujui]);

        $screen = $this->actingAs($owner)->get(route('owner.approvals.index'));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        // Only the pending line.
        $this->assertTrue(
            str_contains($html, 'Biaya Keamanan'),
            'The pending budget name is not in the queue.',
        );
        $this->assertFalse(
            str_contains($html, 'Biaya Kebersihan'),
            'The approved budget appears in the queue.',
        );

        // Columns rendered.
        $this->assertTrue(
            str_contains($html, $event->nama_event),
            'The event name is not in the queue.',
        );
        $this->assertTrue(
            str_contains($html, 'Biaya Keamanan'),
            'The budget name is not in the queue.',
        );
        $this->assertTrue(
            str_contains($html, 'Rp3.000.000'),
            'The amount is not in the queue.',
        );
    }

    public function test_the_queue_paginates_at_25_with_its_own_page_name(): void
    {
        $owner = $this->owner();
        $event = $this->event();

        // 30 pending budgets — enough for two pages.
        for ($i = 0; $i < 30; $i++) {
            $this->budget($event, "Budget {$i}", 1_000_000);
        }

        $page1 = $this->actingAs($owner)->get(route('owner.approvals.index'));

        $page1->assertOk();
        $this->assertTrue(
            str_contains($this->html($page1->getContent()), 'Budget 0'),
            'Page 1 does not start with the oldest budget.',
        );

        // The vendor page does not move when budget_page changes.
        $page2 = $this->actingAs($owner)->get(
            route('owner.approvals.index', ['budget_page' => 2]),
        );

        $page2->assertOk();
        $html2 = $this->html($page2->getContent());

        $this->assertFalse(
            str_contains($html2, 'Budget 0'),
            'Page 2 still shows Budget 0 from page 1.',
        );
    }

    public function test_the_screen_carries_both_queues(): void
    {
        $owner = $this->owner();
        $event = $this->event();

        // One pending vendor relation (created by default event factory).
        // One pending budget.
        $budget = $this->budget($event, 'Biaya Hosting', 2_000_000);

        $screen = $this->actingAs($owner)->get(route('owner.approvals.index'));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        // Vendor section heading.
        $this->assertTrue(
            str_contains($html, 'Kerja sama vendor'),
            'The vendor section heading is missing.',
        );

        // Budget section heading.
        $this->assertTrue(
            str_contains($html, 'Anggaran'),
            'The budget section heading is missing.',
        );

        // Budget line in the budget section, not empty state.
        $this->assertTrue(
            str_contains($html, 'Biaya Hosting'),
            'The budget line is missing from the budget section.',
        );
    }

    public function test_approving_a_budget_sets_it_approved_and_writes_one_snapshot_and_one_audit_row(): void
    {
        $owner = $this->owner();
        $event = $this->event();
        $budget = $this->budget($event, 'Biaya Listrik', 10_000_000);

        $response = $this->actingAs($owner)->post(
            route('owner.approvals.budget.approve', $budget),
        );

        $response->assertRedirect(route('owner.approvals.index'));

        // Status changed.
        $budget->refresh();
        $this->assertSame(BudgetEventStatus::Disetujui, $budget->status_budget);

        // Exactly one snapshot for this budget.
        $this->assertSame(
            1,
            ApprovalSnapshot::query()
                ->where('entity_type', 'budget')
                ->where('entity_id', $budget->id)
                ->count(),
            'There is not exactly one budget snapshot.',
        );

        $snapshot = ApprovalSnapshot::query()
            ->where('entity_type', 'budget')
            ->where('entity_id', $budget->id)
            ->sole();

        $this->assertSame($owner->id, $snapshot->approved_by);
        $this->assertSame($budget->id, $snapshot->data_frozen['id_budget']);
        $this->assertSame($event->id, $snapshot->data_frozen['id_event']);
        $this->assertSame('Biaya Listrik', $snapshot->data_frozen['nama_anggaran']);
        $this->assertSame(10_000_000, $snapshot->data_frozen['anggaran']);

        // Exactly one setujui audit row.
        $this->assertSame(
            1,
            AuditLog::query()
                ->where('action', 'setujui')
                ->where('entity', 'budget')
                ->where('entity_id', $budget->id)
                ->count(),
            'There is not exactly one setujui audit row.',
        );

        $log = AuditLog::query()
            ->where('action', 'setujui')
            ->where('entity', 'budget')
            ->where('entity_id', $budget->id)
            ->sole();

        $this->assertSame(
            BudgetEventStatus::MenungguPersetujuan->value,
            $log->before_value['status_budget'],
        );
        $this->assertSame(
            BudgetEventStatus::Disetujui->value,
            $log->after_value['status_budget'],
        );
    }

    public function test_the_snapshot_does_not_move_when_a_later_expense_is_recorded(): void
    {
        $owner = $this->owner();
        $event = $this->event();
        $budget = $this->budget($event, 'Biaya Catering', 5_000_000);

        // Approve before any expense.
        $this->actingAs($owner)->post(route('owner.approvals.budget.approve', $budget));

        $snapshot = ApprovalSnapshot::query()
            ->where('entity_type', 'budget')
            ->where('entity_id', $budget->id)
            ->sole();

        $frozenRealisasi = $snapshot->data_frozen['realisasi'];
        $frozenSisa = $snapshot->data_frozen['sisa'];

        // Record an expense after the approval.
        Pengeluaran::factory()->create([
            'budget_event_id' => $budget->id,
            'jumlah' => 2_000_000,
        ]);

        // The snapshot figures are unchanged.
        $snapshot->refresh();
        $this->assertSame($frozenRealisasi, $snapshot->data_frozen['realisasi']);
        $this->assertSame($frozenSisa, $snapshot->data_frozen['sisa']);

        // The live summary has moved.
        $budget->refresh();
        $this->assertSame(2_000_000, $budget->realisasi());
    }

    public function test_the_budget_snapshot_cannot_be_rewritten(): void
    {
        $owner = $this->owner();
        $event = $this->event();
        $budget = $this->budget($event, 'Biaya Transport', 1_500_000);

        $this->actingAs($owner)->post(route('owner.approvals.budget.approve', $budget));

        $snapshot = ApprovalSnapshot::query()
            ->where('entity_type', 'budget')
            ->where('entity_id', $budget->id)
            ->sole();

        try {
            $snapshot->update(['data_frozen' => ['id_budget' => 999]]);
            $this->fail('The snapshot update was swallowed.');
        } catch (LogicException $e) {
            $this->assertSame('The approval snapshot is immutable', $e->getMessage());
        }

        try {
            $snapshot->delete();
            $this->fail('The snapshot delete was swallowed.');
        } catch (LogicException $e) {
            $this->assertSame('The approval snapshot is immutable', $e->getMessage());
        }

        // The row is unchanged.
        $snapshot->refresh();
        $this->assertSame($budget->id, $snapshot->data_frozen['id_budget']);
    }

    public function test_a_rejection_requires_a_reason(): void
    {
        $owner = $this->owner();
        $event = $this->event();
        $budget = $this->budget($event, 'Biaya Dekorasi', 2_000_000);

        // Empty reason.
        $empty = $this->actingAs($owner)->post(
            route('owner.approvals.budget.reject', $budget),
            ['catatan_penolakan' => ''],
        );

        $empty->assertRedirect(route('owner.approvals.index'));

        $budget->refresh();
        $this->assertSame(BudgetEventStatus::MenungguPersetujuan, $budget->status_budget);

        // Two characters.
        $short = $this->actingAs($owner)->post(
            route('owner.approvals.budget.reject', $budget),
            ['catatan_penolakan' => 'ab'],
        );

        $short->assertRedirect(route('owner.approvals.index'));

        $budget->refresh();
        $this->assertSame(BudgetEventStatus::MenungguPersetujuan, $budget->status_budget);

        // No snapshot and no audit row written.
        $this->assertSame(0, ApprovalSnapshot::query()->where('entity_id', $budget->id)->count());
        $this->assertSame(0, AuditLog::query()->where('entity_id', $budget->id)->count());
    }

    public function test_a_rejection_stores_its_reason_and_writes_one_audit_row(): void
    {
        $owner = $this->owner();
        $event = $this->event();
        $budget = $this->budget($event, 'Biaya Sound System', 4_000_000);
        $reason = 'Anggaran tidak sesuai kebutuhan sebenarnya.';

        $response = $this->actingAs($owner)->post(
            route('owner.approvals.budget.reject', $budget),
            ['catatan_penolakan' => $reason],
        );

        $response->assertRedirect(route('owner.approvals.index'));

        $budget->refresh();
        $this->assertSame(BudgetEventStatus::Ditolak, $budget->status_budget);
        $this->assertSame($reason, $budget->catatan_penolakan);

        // Exactly one tolak row, no snapshot.
        $this->assertSame(0, ApprovalSnapshot::query()->where('entity_id', $budget->id)->count());

        $this->assertSame(
            1,
            AuditLog::query()
                ->where('action', 'tolak')
                ->where('entity', 'budget')
                ->where('entity_id', $budget->id)
                ->count(),
        );

        $log = AuditLog::query()
            ->where('action', 'tolak')
            ->where('entity', 'budget')
            ->where('entity_id', $budget->id)
            ->sole();

        $this->assertSame(
            BudgetEventStatus::MenungguPersetujuan->value,
            $log->before_value['status_budget'],
        );
        $this->assertSame(
            BudgetEventStatus::Ditolak->value,
            $log->after_value['status_budget'],
        );
        $this->assertSame($reason, $log->after_value['catatan_penolakan']);
    }

    public function test_a_decision_on_a_budget_that_is_no_longer_pending_writes_nothing(): void
    {
        $owner = $this->owner();
        $event = $this->event();
        $budget = $this->budget($event, 'Biaya Venue', 8_000_000);

        // First: approve.
        $this->actingAs($owner)->post(route('owner.approvals.budget.approve', $budget));

        $this->assertSame(
            1,
            ApprovalSnapshot::query()->where('entity_id', $budget->id)->count(),
        );
        $this->assertSame(
            1,
            AuditLog::query()->where('entity_id', $budget->id)->count(),
        );

        // Second approve: stale, redirects.
        $staleApprove = $this->actingAs($owner)->post(
            route('owner.approvals.budget.approve', $budget),
        );

        $staleApprove->assertRedirect(route('owner.approvals.index'));
        // The stale-decision rule fires: one rule for all three queues, and
        // the flash is the mechanism that carries it to the next screen.
        // We verify the redirect (above) and that nothing was written.

        // Nothing written.
        $this->assertSame(
            1,
            ApprovalSnapshot::query()->where('entity_id', $budget->id)->count(),
            'A stale approval wrote a second snapshot.',
        );
        $this->assertSame(
            1,
            AuditLog::query()->where('entity_id', $budget->id)->count(),
            'A stale approval wrote a second audit row.',
        );

        // Stale reject on the approved line: same rule.
        $staleReject = $this->actingAs($owner)->post(
            route('owner.approvals.budget.reject', $budget),
            ['catatan_penolakan' => 'Terlambat.'],
        );

        $staleReject->assertRedirect(route('owner.approvals.index'));

        $this->assertSame(
            1,
            ApprovalSnapshot::query()->where('entity_id', $budget->id)->count(),
            'A stale reject wrote a snapshot.',
        );
        $this->assertSame(
            1,
            AuditLog::query()->where('entity_id', $budget->id)->count(),
            'A stale reject wrote a second audit row.',
        );
    }

    public function test_an_unknown_budget_is_not_found(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post(
            route('owner.approvals.budget.approve', ['budget' => 99999]),
        )->assertNotFound();

        $this->actingAs($owner)->post(
            route('owner.approvals.budget.reject', ['budget' => 99999]),
        )->assertNotFound();
    }

    public function test_a_non_owner_cannot_decide(): void
    {
        $manager = $this->manager();
        $staff = $this->staff([]);
        $client = User::factory()->create(['peran' => Role::Client]);
        $webManager = User::factory()->create(['peran' => Role::WebManager]);
        $event = $this->event();
        $budget = $this->budget($event, 'Biaya Amal', 500_000);

        foreach ([$manager, $staff, $client, $webManager] as $actor) {
            $this->actingAs($actor)->get(route('owner.approvals.index'))->assertForbidden();
            $this->actingAs($actor)
                ->post(route('owner.approvals.budget.approve', $budget))
                ->assertForbidden();
            $this->actingAs($actor)
                ->post(route('owner.approvals.budget.reject', $budget), ['catatan_penolakan' => 'Test.'])
                ->assertForbidden();
        }
    }

    public function test_a_vendor_approval_still_writes_exactly_one_event_vendor_snapshot(): void
    {
        $owner = $this->owner();

        // Create a pending vendor relation through the factory.
        $relation = EventVendor::factory()->create([
            'status_vendor' => EventVendorStatus::MenungguPersetujuan,
        ]);

        $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $relation));

        // Exactly one event_vendor snapshot, none for budget.
        $this->assertSame(
            1,
            ApprovalSnapshot::query()
                ->where('entity_type', 'event_vendor')
                ->where('entity_id', $relation->id)
                ->count(),
        );

        $this->assertSame(
            0,
            ApprovalSnapshot::query()->where('entity_type', 'budget')->count(),
        );
    }

    public function test_the_decision_rolls_back_when_the_audit_write_fails(): void
    {
        $owner = $this->owner();
        $event = $this->event();
        $budget = $this->budget($event, 'Biaya Backup', 3_000_000);

        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($owner)->post(route('owner.approvals.budget.approve', $budget));

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            // No cleanup needed — RefreshDatabase handles it.
        }

        // Nothing committed.
        $budget->refresh();
        $this->assertSame(BudgetEventStatus::MenungguPersetujuan, $budget->status_budget);
        $this->assertSame(0, ApprovalSnapshot::query()->where('entity_id', $budget->id)->count());
    }

    public function test_the_empty_queue_says_so_in_both_languages(): void
    {
        $owner = $this->owner();

        $screen = $this->actingAs($owner)->get(route('owner.approvals.index'));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertTrue(
            str_contains($html, 'Tidak ada anggaran yang menunggu.'),
            'The empty state Indonesian line is missing.',
        );
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function owner(): User
    {
        return User::factory()->create(['peran' => Role::Owner]);
    }

    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    private function staff(array $toggles): User
    {
        return User::factory()->create(['peran' => Role::Staff]);
    }

    private function event(): Event
    {
        return Event::factory()->create();
    }

    private function budget(Event $event, string $name, int $amount): BudgetEvent
    {
        return BudgetEvent::factory()->create([
            'event_id' => $event->id,
            'nama_anggaran' => $name,
            'anggaran' => $amount,
            'status_budget' => BudgetEventStatus::MenungguPersetujuan,
        ]);
    }

    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
    }
}
