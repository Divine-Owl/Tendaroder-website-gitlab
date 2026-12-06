<?php

namespace Tests\Feature\Reports;

use App\Enums\BudgetEventStatus;
use App\Enums\EventVendorStatus;
use App\Enums\Role;
use App\Models\ApprovalSnapshot;
use App\Models\AuditLog;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\Pengeluaran;
use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Owner's report screen (concept/08-reports-audit.md:58-70,
 * concept/pages/reports.md:56-61).
 *
 * One route serves the three readings: the event report is live, the vendor
 * report's cooperation block is frozen, and the budgeting report is frozen
 * with the variance beside it. The screen is the Owner's alone, and it writes
 * nothing.
 */
class OwnerReportTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_every_role_but_the_owner_is_refused(): void
    {
        // A guest is sent to the sign-in screen, not refused. The guest is
        // checked first: `actingAs` keeps the account on the guard for the
        // rest of the test.
        $this->get(route('owner.reports.index'))->assertRedirect(route('login'));

        foreach ([Role::Manager, Role::Staff, Role::WebManager, Role::Client] as $role) {
            $user = User::factory()->create(['peran' => $role]);

            foreach (['event', 'vendor', 'budgeting'] as $key) {
                $this->actingAs($user)
                    ->get(route('owner.reports.index', ['report' => $key]))
                    ->assertForbidden();
            }
        }
    }

    public function test_the_owner_event_report_is_live_and_says_so(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $response = $this->actingAs($owner)->get(route('owner.reports.index', ['report' => 'event']));

        $response->assertOk();

        $content = $response->getContent();

        // The screen says that an event is never frozen, in the active language.
        $this->assertStringContainsString(
            'Event tidak pernah dibekukan.',
            $content,
            'The screen does not say that the event report is live.',
        );

        $this->assertStringContainsString('Seminar Teknologi', $content, 'The live event is not listed.');

        // The reading is live: a renamed event shows its new name at once.
        $event->nama_event = 'Seminar Teknologi 2026';
        $event->save();

        $renamed = $this->actingAs($owner)->get(route('owner.reports.index', ['report' => 'event']));

        $renamed->assertOk();

        $this->assertStringContainsString(
            'Seminar Teknologi 2026',
            $renamed->getContent(),
            'The live event report did not follow the rename.',
        );
    }

    public function test_the_owner_budget_report_shows_the_frozen_figures(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $this->approveBudget($budget, $owner);

        $response = $this->actingAs($owner)->get(route('owner.reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        $content = $response->getContent();

        $rows = $this->rows($this->rowsBlock($content));

        $this->assertCount(1, $rows, 'The frozen report does not hold the approved line.');

        $row = $rows[0];

        $this->assertStringContainsString('Seminar Teknologi', $row, 'The frozen row does not name its event.');
        $this->assertStringContainsString('Penyewaan Tenda', $row, 'The frozen row does not name its category.');
        $this->assertStringContainsString('Rp10.000.000', $row, 'The frozen budget is not the approved one.');
        $this->assertStringContainsString('Rp8.500.000', $row, 'The frozen realisation is not the approved one.');
        $this->assertStringContainsString('Rp1.500.000', $row, 'The frozen remaining is not the approved one.');
        $this->assertStringContainsString('85%', $row, 'The frozen percentage is not the approved one.');
        $this->assertStringContainsString('Dalam Batas', $row, 'The frozen limit status is not the approved one.');

        // The trailer totals the frozen figures.
        $trailer = $this->trailer($content);

        $this->assertStringContainsString('Rp10.000.000', $trailer, 'The trailer does not total the frozen budget.');
        $this->assertStringContainsString('Rp8.500.000', $trailer, 'The trailer does not total the frozen realisation.');
        $this->assertStringContainsString('Rp1.500.000', $trailer, 'The trailer does not total the frozen remaining.');
    }

    public function test_the_frozen_figures_do_not_move_when_the_live_line_changes(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $this->approveBudget($budget, $owner);

        $approved = $this->actingAs($owner)->get(route('owner.reports.index', ['report' => 'budgeting']));

        $approved->assertOk();

        // An expense lands after the approval.
        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 500_000]);

        $after = $this->actingAs($owner)->get(route('owner.reports.index', ['report' => 'budgeting']));

        $after->assertOk();

        $rows = $this->rows($this->rowsBlock($after->getContent()));

        $this->assertCount(1, $rows, 'The frozen report does not hold the approved line.');

        $row = $rows[0];

        $this->assertStringContainsString('Rp10.000.000', $row, 'The frozen budget moved with the live expense.');
        $this->assertStringContainsString('Rp8.500.000', $row, 'The frozen realisation moved with the live expense.');
        $this->assertStringContainsString('Rp1.500.000', $row, 'The frozen remaining moved with the live expense.');

        // The variance is what says that something moved.
        $this->assertStringContainsString(
            '-Rp500.000',
            $this->varianceCell($row),
            'The variance does not report the later expense.',
        );
    }

    public function test_the_variance_carries_its_sign_and_the_rust_tone(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $this->approveBudget($budget, $owner);

        // The line is re-priced after the approval: the remaining grew.
        $budget->anggaran = 12_000_000;
        $budget->save();

        $response = $this->actingAs($owner)->get(route('owner.reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        $cell = $this->varianceCell($this->rows($this->rowsBlock($response->getContent()))[0]);

        $this->assertStringContainsString('+Rp2.000.000', $cell, 'The variance does not carry its sign.');
        $this->assertStringContainsString('text-rust', $cell, 'A non-zero variance is not in the rust tone.');
    }

    public function test_a_zero_variance_has_no_sign_and_no_rust(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $this->approveBudget($budget, $owner);

        $response = $this->actingAs($owner)->get(route('owner.reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        $cell = $this->varianceCell($this->rows($this->rowsBlock($response->getContent()))[0]);

        $this->assertStringContainsString('0', $cell, 'An unchanged line does not show a zero variance.');
        $this->assertFalse(str_contains($cell, '+'), 'A zero variance carries a sign.');
        $this->assertFalse(str_contains($cell, '-Rp'), 'A zero variance carries a sign.');
        $this->assertFalse(str_contains($cell, 'text-rust'), 'A zero variance is in the rust tone.');
    }

    public function test_a_deactivated_line_renders_its_frozen_figures_and_an_em_dash(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $this->approveBudget($budget, $owner);

        $budget->delete();

        $response = $this->actingAs($owner)->get(route('owner.reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        $rows = $this->rows($this->rowsBlock($response->getContent()));

        $this->assertCount(1, $rows, 'A deactivated line left the frozen report.');

        $row = $rows[0];

        $this->assertStringContainsString('Rp10.000.000', $row, 'The frozen figures did not survive the deactivation.');
        $this->assertStringContainsString('Rp8.500.000', $row, 'The frozen figures did not survive the deactivation.');
        $this->assertStringContainsString('Rp1.500.000', $row, 'The frozen figures did not survive the deactivation.');

        $cell = $this->varianceCell($row);

        $this->assertStringContainsString('—', $cell, 'A deactivated line does not show an em dash.');
        $this->assertStringContainsString('Nonaktif', $cell, 'A deactivated line is not marked as one.');
    }

    public function test_a_line_without_an_approved_snapshot_is_excluded_with_a_count(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $approved = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        $this->approveBudget($approved, $owner);

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Dekorasi Panggung',
            'kategori_biaya' => 'Dekorasi Panggung',
            'anggaran' => 3_000_000,
        ]);

        $response = $this->actingAs($owner)->get(route('owner.reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        $content = $response->getContent();

        $this->assertFalse(
            str_contains($this->rowsBlock($content), 'Dekorasi Panggung'),
            'A line without an approved snapshot is shown.',
        );

        $this->assertStringContainsString(
            '1 baris anggaran tanpa snapshot persetujuan',
            $content,
            'The screen does not count the line it left out.',
        );
    }

    public function test_the_as_of_filter_changes_which_snapshot_is_reported(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-19 10:00:00'));
        $this->approveBudget($budget, $owner);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 1_000_000]);

        $budget->refresh();
        $budget->status_budget = BudgetEventStatus::MenungguPersetujuan;
        $budget->save();

        Carbon::setTestNow(Carbon::parse('2026-10-20 10:00:00'));
        $this->approveBudget($budget, $owner);

        $onTheNineteenth = $this->actingAs($owner)->get(route('owner.reports.index', [
            'report' => 'budgeting',
            'as_of' => '2026-10-19',
        ]));

        $onTheNineteenth->assertOk();

        $rows = $this->rows($this->rowsBlock($onTheNineteenth->getContent()));

        $this->assertCount(1, $rows, 'The cutoff did not read the first approval.');
        $this->assertStringContainsString(
            'Rp10.000.000',
            $rows[0],
            'The first reading does not show the remaining of the first approval.',
        );
        $this->assertFalse(
            str_contains($rows[0], 'Rp9.000.000'),
            'The first reading shows the second approval.',
        );

        $onTheTwentieth = $this->actingAs($owner)->get(route('owner.reports.index', [
            'report' => 'budgeting',
            'as_of' => '2026-10-20',
        ]));

        $onTheTwentieth->assertOk();

        $rows = $this->rows($this->rowsBlock($onTheTwentieth->getContent()));

        $this->assertCount(1, $rows, 'The cutoff did not read the second approval.');
        $this->assertStringContainsString(
            'Rp9.000.000',
            $rows[0],
            'The second reading does not show the remaining of the second approval.',
        );
    }

    public function test_an_invalid_as_of_is_ignored(): void
    {
        $owner = $this->owner();

        // A crafted cutoff is not a cutoff: the screen renders the reading
        // without it, because a filter never errors (the master plan's R19).
        foreach (['2026-02-31', 'kemarin'] as $cutoff) {
            $response = $this->actingAs($owner)->get(route('owner.reports.index', [
                'report' => 'budgeting',
                'as_of' => $cutoff,
            ]));

            $response->assertOk();

            $this->assertFalse(
                str_contains($response->getContent(), $cutoff),
                'A value that is not a real day was read as a cutoff.',
            );
        }
    }

    public function test_the_owner_vendor_report_shows_the_frozen_cooperation(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Tenda Panggung',
        ]);

        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'Tenda Utama',
            'jenis_vendor' => 'Tenda',
        ]);

        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $this->approveRelation($relation, $owner);

        $response = $this->actingAs($owner)->get(route('owner.reports.index', ['report' => 'vendor']));

        $response->assertOk();

        $rows = $this->rows($this->cooperationBlock($response->getContent()));

        $this->assertCount(1, $rows, 'The frozen cooperation block does not hold the approved relation.');

        $row = $rows[0];

        $this->assertStringContainsString('Tenda Utama', $row, 'The frozen row does not name its vendor.');
        $this->assertStringContainsString('Tenda', $row, 'The frozen row does not name its service type.');
        $this->assertStringContainsString('Seminar Teknologi', $row, 'The frozen row does not name its event.');
        $this->assertStringContainsString('Tenda Panggung', $row, 'The frozen row does not name its need.');
        $this->assertStringContainsString('Disetujui', $row, 'The frozen row does not carry its status chip.');
    }

    public function test_the_vendor_status_variance_shows_the_live_status_when_it_differs(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Tenda Panggung',
        ]);

        $vendor = Vendor::factory()->create(['nama_vendor' => 'Tenda Utama', 'jenis_vendor' => 'Tenda']);

        $edited = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $this->approveRelation($edited, $owner);

        // The relation is edited after the approval, so it waits again.
        $edited->refresh();
        $edited->status_vendor = EventVendorStatus::MenungguPersetujuan;
        $edited->save();

        $untouched = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $this->approveRelation($untouched, $owner);

        $response = $this->actingAs($owner)->get(route('owner.reports.index', ['report' => 'vendor']));

        $response->assertOk();

        $rows = $this->rows($this->cooperationBlock($response->getContent()));

        $this->assertCount(2, $rows, 'The frozen cooperation block does not hold both relations.');

        $changed = $this->statusVarianceCell($rows[0]);
        $same = $this->statusVarianceCell($rows[1]);

        $this->assertStringContainsString(
            'Disetujui → Menunggu Persetujuan',
            $changed,
            'The variance does not show the live status beside the frozen one.',
        );
        $this->assertStringContainsString('text-rust', $changed, 'The variance is not in the rust tone.');

        $this->assertStringContainsString('—', $same, 'An unchanged relation does not show an em dash.');
        $this->assertFalse(str_contains($same, 'text-rust'), 'An unchanged relation is in the rust tone.');
    }

    public function test_the_register_and_the_cooperation_block_paginate_independently(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create();
        $need = KebutuhanEvent::factory()->create(['event_id' => $event->id]);

        foreach (Vendor::factory()->count(26)->create() as $vendor) {
            $relation = EventVendor::factory()->create([
                'event_id' => $event->id,
                'vendor_id' => $vendor->id,
                'kebutuhan_event_id' => $need->id,
            ]);

            $this->approveRelation($relation, $owner);
        }

        $registerPage = $this->actingAs($owner)->get(route('owner.reports.index', [
            'report' => 'vendor',
            'page' => 2,
        ]));

        $registerPage->assertOk();

        $this->assertCount(
            1,
            $this->rows($this->registerBlock($registerPage->getContent())),
            'The register did not move to page 2.',
        );
        $this->assertCount(
            25,
            $this->rows($this->cooperationBlock($registerPage->getContent())),
            'The cooperation block moved with the register.',
        );

        $cooperationPage = $this->actingAs($owner)->get(route('owner.reports.index', [
            'report' => 'vendor',
            'relation_page' => 2,
        ]));

        $cooperationPage->assertOk();

        $this->assertCount(
            25,
            $this->rows($this->registerBlock($cooperationPage->getContent())),
            'The register moved with the cooperation block.',
        );
        $this->assertCount(
            1,
            $this->rows($this->cooperationBlock($cooperationPage->getContent())),
            'The cooperation block did not move to page 2.',
        );
    }

    public function test_the_owner_screen_exports_through_the_owners_own_routes(): void
    {
        $owner = $this->owner();

        foreach (['event', 'vendor', 'budgeting'] as $key) {
            $content = $this->actingAs($owner)
                ->get(route('owner.reports.index', ['report' => $key]))
                ->assertOk()
                ->getContent();

            // Task 45's three caps text buttons, and every one of them on the
            // Owner's own route: an export that fell back to the operational
            // route would read the live figures instead of the frozen
            // snapshot, so the target matters as much as the label.
            $this->assertStringContainsString('Cetak', $content);
            $this->assertStringContainsString('CSV', $content);
            $this->assertStringContainsString('PDF', $content);

            $this->assertStringContainsString(
                route('owner.reports.export.csv'),
                $content,
                'The CSV control does not point at the Owner\'s own export route.',
            );

            // Blade escapes the query string's `&`, so the assertion pins the
            // route and the flag instead of the escaped URL.
            $this->assertStringContainsString(
                route('owner.reports.print'),
                $content,
                'The print control does not point at the Owner\'s own print route.',
            );
            $this->assertStringContainsString(
                'format=pdf',
                $content,
                'The PDF control does not carry the PDF flag.',
            );
        }
    }

    public function test_opening_every_report_writes_nothing(): void
    {
        $owner = $this->owner();

        $audits = AuditLog::query()->count();
        $snapshots = ApprovalSnapshot::query()->count();

        foreach (['event', 'vendor', 'budgeting'] as $key) {
            foreach ([null, '2026-10-20'] as $asOf) {
                $parameters = ['report' => $key];

                if ($asOf !== null) {
                    $parameters['as_of'] = $asOf;
                }

                $this->actingAs($owner)
                    ->get(route('owner.reports.index', $parameters))
                    ->assertOk();
            }
        }

        $this->assertSame($audits, AuditLog::query()->count(), 'Reading a report wrote an audit row.');
        $this->assertSame($snapshots, ApprovalSnapshot::query()->count(), 'Reading a report froze something.');
    }

    private function owner(): User
    {
        return User::factory()->create(['peran' => Role::Owner]);
    }

    /**
     * The Owner approves a budget line through the real route, and the
     * snapshot it writes is the one the report reads.
     */
    private function approveBudget(BudgetEvent $budget, User $owner): void
    {
        $this->actingAs($owner)->post(route('owner.approvals.budget.approve', $budget));

        $budget->refresh();
    }

    /**
     * The Owner approves a cooperation through the real route, and the
     * snapshot it writes is the one the report reads.
     */
    private function approveRelation(EventVendor $relation, User $owner): void
    {
        $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $relation));

        $relation->refresh();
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
     * The block of one report section, isolated by its label.
     */
    private function section(string $content, string $label): string
    {
        preg_match(
            '/<section[^>]*aria-label="'.preg_quote($label, '/').'"[^>]*>(.*?)<\/section>/s',
            $this->html($content),
            $matches,
        );

        return $matches[1] ?? '';
    }

    /**
     * The frozen trailer: the totals of the whole frozen set.
     */
    private function trailer(string $content): string
    {
        return $this->section($content, 'Total anggaran / Total budget');
    }

    /**
     * The block that holds the frozen budget lines.
     */
    private function rowsBlock(string $content): string
    {
        return $this->section($content, 'Daftar anggaran / Budget rows');
    }

    /**
     * The block that holds the live vendor register.
     */
    private function registerBlock(string $content): string
    {
        return $this->section($content, 'Pendaftaran vendor / Vendor register');
    }

    /**
     * The block that holds the frozen cooperation rows.
     */
    private function cooperationBlock(string $content): string
    {
        return $this->section($content, 'Kerja sama yang disetujui / Approved cooperation');
    }

    /**
     * The rendered table body, or an empty string when the block shows no
     * table.
     */
    private function table(string $content): string
    {
        preg_match('/<tbody>(.*?)<\/tbody>/s', $this->html($content), $matches);

        return $matches[1] ?? '';
    }

    /**
     * The rendered body rows, one string per row.
     *
     * @return list<string>
     */
    private function rows(string $content): array
    {
        preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $this->table($content), $matches);

        return $matches[1] ?? [];
    }

    /**
     * The text of one row's cells, in column order.
     *
     * @return list<string>
     */
    private function cells(string $row): array
    {
        preg_match_all('/<td[^>]*>(.*?)<\/td>/s', $row, $matches);

        return $matches[1] ?? [];
    }

    /**
     * The variance cell of a budget row — the last of its columns.
     */
    private function varianceCell(string $row): string
    {
        $cells = $this->cells($row);

        return (string) end($cells);
    }

    /**
     * The variance cell of a cooperation row — the last of its columns.
     */
    private function statusVarianceCell(string $row): string
    {
        $cells = $this->cells($row);

        return (string) end($cells);
    }
}
