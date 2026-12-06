<?php

namespace Tests\Feature\Reports;

use App\Approvals\ApprovalSnapshotRecorder;
use App\Enums\BudgetEventStatus;
use App\Enums\EventVendorStatus;
use App\Enums\Role;
use App\Http\Controllers\Reports\Data\OwnerBudgetReport;
use App\Http\Controllers\Reports\Data\OwnerVendorReport;
use App\Http\Controllers\Reports\Data\ReportFilters;
use App\Http\Controllers\Reports\Data\Snapshot;
use App\Models\ApprovalSnapshot;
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
 * The Owner's frozen readings (concept/08-reports-audit.md:58-70,
 * concept/pages/reports.md:56-61).
 *
 * The budgeting report reads the approval snapshots, the vendor report reads
 * the cooperation snapshots, and the variance is the one number that says
 * what moved after the approval. The snapshots are built through the real
 * approval route, so a change in the frozen payload turns these tests red
 * instead of rendering blanks.
 */
class OwnerReportDataTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_the_latest_snapshot_per_entity_wins(): void
    {
        $owner = $this->owner();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-20 10:00:00'));
        $this->approveBudget($budget, $owner);

        // The line is edited and waits for a second decision.
        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 500_000]);

        $budget->status_budget = BudgetEventStatus::MenungguPersetujuan;
        $budget->save();

        Carbon::setTestNow(Carbon::parse('2026-10-20 16:00:00'));
        $this->approveBudget($budget, $owner);

        $latest = Snapshot::latestPerEntity('budget', null);

        $this->assertCount(1, $latest, 'Two snapshots of one line must leave one operative row.');
        $this->assertSame($budget->id, array_key_first($latest), 'The operative row is not keyed by the line id.');
        $this->assertSame(
            '2026-10-20 16:00:00',
            $latest[$budget->id]->approved_at->format('Y-m-d H:i:s'),
            'The operative snapshot is not the newer one.',
        );

        $report = new OwnerBudgetReport(new ReportFilters(report: 'budgeting'), null);

        $this->assertCount(1, $report->rows(), 'The report must show the line once.');

        $line = $report->line($latest[$budget->id]);

        $this->assertSame(500_000, $line['realisasi'], 'The frozen realisation is not the newer one.');
        $this->assertSame(9_500_000, $line['sisa'], 'The frozen remaining is not the newer one.');
    }

    public function test_the_as_of_cutoff_picks_the_snapshot_of_that_day(): void
    {
        $owner = $this->owner();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-20 10:00:00'));
        $this->approveBudget($budget, $owner);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 500_000]);

        $budget->status_budget = BudgetEventStatus::MenungguPersetujuan;
        $budget->save();

        Carbon::setTestNow(Carbon::parse('2026-10-20 16:00:00'));
        $this->approveBudget($budget, $owner);

        // The cutoff is inclusive of its whole day: the 16:00 approval of the
        // 20th is inside it.
        $onTheDay = Snapshot::latestPerEntity('budget', Carbon::parse('2026-10-20'));

        $this->assertCount(1, $onTheDay, 'The cutoff of the approval day must keep the approval.');
        $this->assertSame(
            '2026-10-20 16:00:00',
            $onTheDay[$budget->id]->approved_at->format('Y-m-d H:i:s'),
            'The cutoff did not pick the later approval of that day.',
        );

        $theDayBefore = Snapshot::latestPerEntity('budget', Carbon::parse('2026-10-19'));

        $this->assertCount(0, $theDayBefore, 'A cutoff before the approval must keep nothing.');

        $filters = new ReportFilters(report: 'budgeting');

        $this->assertCount(
            1,
            (new OwnerBudgetReport($filters, Carbon::parse('2026-10-20')))->rows(),
            'The report did not read the snapshot of that day.',
        );

        $this->assertCount(
            0,
            (new OwnerBudgetReport($filters, Carbon::parse('2026-10-19')))->rows(),
            'The report read a snapshot that was not approved yet.',
        );
    }

    public function test_the_frozen_payload_is_read_with_defaults(): void
    {
        $owner = $this->owner();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        // A snapshot from an older deploy: the recorder wrote it, but it does
        // not carry every key this report reads.
        $snapshot = ApprovalSnapshotRecorder::record($owner, 'budget', $budget->id, [
            'nama_anggaran' => 'Penyewaan Tenda',
        ]);

        $frozen = Snapshot::frozen($snapshot, [
            'nama_anggaran' => '',
            'kategori_biaya' => '',
            'anggaran' => 0,
            'realisasi' => 0,
            'sisa' => 0,
            'status_batas' => null,
        ]);

        $this->assertSame('Penyewaan Tenda', $frozen['nama_anggaran'], 'The payload key was not read.');
        $this->assertSame(0, $frozen['anggaran'], 'The missing key did not fall back to its default.');
        $this->assertSame(0, $frozen['sisa'], 'The missing key did not fall back to its default.');
        $this->assertNull($frozen['status_batas'], 'The missing key did not fall back to its default.');

        $report = new OwnerBudgetReport(new ReportFilters(report: 'budgeting'), null);

        $line = $report->line($snapshot);

        $this->assertSame(0, $line['anggaran'], 'The missing figure did not render as its default.');
        $this->assertSame(0, $line['realisasi'], 'The missing figure did not render as its default.');
        $this->assertSame(0, $line['sisa'], 'The missing figure did not render as its default.');
        $this->assertSame('Penyewaan Tenda', $line['nama_anggaran'], 'The payload name was not read.');
    }

    public function test_the_variance_is_the_live_remaining_minus_the_frozen_remaining(): void
    {
        $owner = $this->owner();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $snapshot = $this->approveBudget($budget, $owner);

        // An expense lands after the approval: the live remaining is
        // 10.000.000 - 9.000.000 = 1.000.000, the frozen one is 1.500.000.
        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 500_000]);

        $report = new OwnerBudgetReport(new ReportFilters(report: 'budgeting'), null);

        $line = $report->line($snapshot);

        $this->assertSame(1_500_000, $line['sisa'], 'The frozen remaining is not the approved one.');
        $this->assertSame(-500_000, $line['selisih'], 'The variance is not the live remaining minus the frozen one.');
        $this->assertFalse($line['nonaktif'], 'A live line is not a deactivated one.');
    }

    public function test_a_zero_variance_is_zero(): void
    {
        $owner = $this->owner();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $snapshot = $this->approveBudget($budget, $owner);

        $report = new OwnerBudgetReport(new ReportFilters(report: 'budgeting'), null);

        $this->assertSame(0, $report->line($snapshot)['selisih'], 'An unchanged line does not have a zero variance.');
    }

    public function test_a_deactivated_line_has_no_variance(): void
    {
        $owner = $this->owner();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $snapshot = $this->approveBudget($budget, $owner);

        // The line is withdrawn after the approval: the Owner approved money
        // for it, so its frozen figures stay — but there is no live figure to
        // subtract from.
        $budget->delete();

        $report = new OwnerBudgetReport(new ReportFilters(report: 'budgeting'), null);

        $line = $report->line($snapshot);

        $this->assertNull($line['selisih'], 'A deactivated line has a variance.');
        $this->assertTrue($line['nonaktif'], 'A deactivated line is not marked as one.');
        $this->assertSame(10_000_000, $line['anggaran'], 'The frozen figures did not survive the deactivation.');
        $this->assertSame(1_500_000, $line['sisa'], 'The frozen figures did not survive the deactivation.');

        $this->assertCount(1, $report->rows(), 'A deactivated line left the frozen report.');
    }

    public function test_a_line_without_a_snapshot_is_counted_as_excluded(): void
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
            'nama_anggaran' => 'Konsumsi',
            'kategori_biaya' => 'Konsumsi',
            'anggaran' => 1_000_000,
        ]);

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Dekorasi',
            'kategori_biaya' => 'Dekorasi',
            'anggaran' => 1_000_000,
        ]);

        $report = new OwnerBudgetReport(new ReportFilters(report: 'budgeting'), null);

        $this->assertSame(2, $report->excludedCount(), 'The lines without an approved snapshot are not counted.');
        $this->assertCount(1, $report->rows(), 'A line without an approved snapshot is shown.');
    }

    public function test_the_frozen_summary_totals_the_frozen_figures(): void
    {
        $owner = $this->owner();
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $tent = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($tent, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $this->approveBudget($tent, $owner);

        $food = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Konsumsi',
            'kategori_biaya' => 'Konsumsi',
            'anggaran' => 5_000_000,
        ]);

        Pengeluaran::factory()->for($food, 'budgetEvent')->create(['jumlah' => 4_000_000]);

        $this->approveBudget($food, $owner);

        $report = new OwnerBudgetReport(new ReportFilters(report: 'budgeting'), null);

        $summary = $report->summary();

        $this->assertSame(15_000_000, $summary['anggaran'], 'The summary does not total the frozen budget.');
        $this->assertSame(12_500_000, $summary['realisasi'], 'The summary does not total the frozen realisation.');
        $this->assertSame(2_500_000, $summary['sisa'], 'The summary does not total the frozen remaining.');
        $this->assertSame(833, $summary['tenths'], 'The percentage is not derived from the frozen totals.');
        $this->assertSame('Dalam Batas', $summary['batas']->value, 'The limit is not derived from the frozen totals.');
        $this->assertSame(0, $summary['selisih'], 'The summary variance is not the sum of the rows.');

        // One expense lands after the approvals: the tent's live remaining is
        // 1.000.000 against the frozen 1.500.000. A second reading is a
        // second report, exactly as a second request would be.
        Pengeluaran::factory()->for($tent, 'budgetEvent')->create(['jumlah' => 500_000]);

        $summary = (new OwnerBudgetReport(new ReportFilters(report: 'budgeting'), null))->summary();

        $this->assertSame(-500_000, $summary['selisih'], 'The summary variance does not move with the rows.');
        $this->assertSame(15_000_000, $summary['anggaran'], 'The frozen total moved with the live expense.');
        $this->assertSame(12_500_000, $summary['realisasi'], 'The frozen total moved with the live expense.');
    }

    public function test_the_cooperation_block_reads_the_frozen_status_and_compares_it_with_the_live_one(): void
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

        $edited = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $snapshot = $this->approveRelation($edited, $owner);

        // The relation is edited after the approval, so it waits again.
        $edited->status_vendor = EventVendorStatus::MenungguPersetujuan;
        $edited->save();

        $unchanged = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $unchangedSnapshot = $this->approveRelation($unchanged, $owner);

        $report = new OwnerVendorReport(new ReportFilters(report: 'vendor'), null);

        $line = $report->relation($snapshot);

        $this->assertSame(EventVendorStatus::Disetujui, $line['status'], 'The frozen status was not read.');
        $this->assertSame(
            EventVendorStatus::MenungguPersetujuan,
            $line['live_status'],
            'The live status was not compared with the frozen one.',
        );
        $this->assertFalse($line['nonaktif'], 'A live relation is not a deactivated one.');
        $this->assertSame('Tenda Utama', $line['vendor'], 'The frozen vendor name was not read.');
        $this->assertSame('Tenda', $line['jenis'], 'The frozen service type was not read.');
        $this->assertSame('Seminar Teknologi', $line['event'], 'The frozen event name was not read.');
        $this->assertSame('Tenda Panggung', $line['kebutuhan'], 'The frozen need name was not read.');

        $untouched = $report->relation($unchangedSnapshot);

        $this->assertNull($untouched['live_status'], 'An unchanged relation reports a live status.');
        $this->assertSame(EventVendorStatus::Disetujui, $untouched['status'], 'The frozen status was not read.');

        $this->assertCount(2, $report->relations(), 'The frozen cooperation block does not hold both relations.');
    }

    private function owner(): User
    {
        return User::factory()->create(['peran' => Role::Owner]);
    }

    /**
     * The Owner approves a budget line through the real route, and the
     * snapshot it writes is the one this test reads.
     */
    private function approveBudget(BudgetEvent $budget, User $owner): ApprovalSnapshot
    {
        $this->actingAs($owner)->post(route('owner.approvals.budget.approve', $budget));

        // The approval wrote the line in another request, so this instance
        // reads the decision back before the test touches it again.
        $budget->refresh();

        return ApprovalSnapshot::query()
            ->where('entity_type', 'budget')
            ->where('entity_id', $budget->id)
            ->orderByDesc('id')
            ->firstOrFail();
    }

    /**
     * The Owner approves a cooperation through the real route, and the
     * snapshot it writes is the one this test reads.
     */
    private function approveRelation(EventVendor $relation, User $owner): ApprovalSnapshot
    {
        $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $relation));

        // The approval wrote the relation in another request, so this
        // instance reads the decision back before the test touches it again.
        $relation->refresh();

        return ApprovalSnapshot::query()
            ->where('entity_type', 'event_vendor')
            ->where('entity_id', $relation->id)
            ->orderByDesc('id')
            ->firstOrFail();
    }
}
