<?php

namespace Tests\Feature\Reports;

use App\Budget\BudgetSummary;
use App\Enums\BudgetEventStatus;
use App\Enums\BudgetLimitStatus;
use App\Enums\EventStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\VendorStatus;
use App\Http\Controllers\Reports\Data\BudgetingReport;
use App\Http\Controllers\Reports\Data\EventReport;
use App\Http\Controllers\Reports\Data\ReportFilters;
use App\Http\Controllers\Reports\Data\ReportRegistry;
use App\Http\Controllers\Reports\Data\Rupiah;
use App\Http\Controllers\Reports\Data\VendorReport;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\Pengeluaran;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * The report data layer (concept/08-reports-audit.md:38-70,
 * concept/pages/reports.md:23-44).
 *
 * The three builders read the live data the operational reports show. This
 * file proves the reading itself — the ordering, the filters, the summary
 * arithmetic and the specification's worked example — and the screen's own
 * rendering is proved in the three screen test files beside it.
 */
class ReportDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_rupiah_formats_a_whole_amount(): void
    {
        // The specification's own rendering: `Rp` with dots as the thousands
        // separator (concept/07-budgeting.md:100-112).
        $this->assertSame('Rp10.000.000', Rupiah::format(10_000_000));
        $this->assertSame('Rp0', Rupiah::format(0));
        $this->assertSame('Rp1.500', Rupiah::format(1_500));
    }

    public function test_rupiah_renders_a_sign(): void
    {
        // The signed form is what the variance column needs (the master
        // plan's R1): `+`/`-`, and a bare `0` for no change.
        $this->assertSame('+Rp1.500.000', Rupiah::signed(1_500_000));
        $this->assertSame('-Rp1.500.000', Rupiah::signed(-1_500_000));
        $this->assertSame('0', Rupiah::signed(0));
    }

    public function test_the_registry_offers_only_the_readable_reports(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => ['vendor' => ['read' => true, 'write' => false]],
        ]);

        // Write implies read: an account that may mutate a module must be
        // able to see the result (User::moduleCapability()).
        $writer = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => ['event' => ['read' => false, 'write' => true]],
        ]);

        $manager = User::factory()->create(['peran' => Role::Manager]);
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $webManager = User::factory()->create(['peran' => Role::WebManager]);
        $client = User::factory()->create(['peran' => Role::Client]);

        $this->assertSame(['vendor'], ReportRegistry::readable($staff), 'The staff account sees more than the module its Manager granted.');
        $this->assertSame(['event'], ReportRegistry::readable($writer), 'A write-only grant does not let the account read the report.');

        $this->assertSame(['event', 'vendor', 'budgeting'], ReportRegistry::readable($manager), 'The Manager does not see all three reports.');
        $this->assertSame(['event', 'vendor', 'budgeting'], ReportRegistry::readable($owner), 'The Owner does not see all three reports.');
        $this->assertSame(['event', 'vendor', 'budgeting'], ReportRegistry::readable($webManager), 'The Web Manager does not see all three reports.');

        $this->assertSame([], ReportRegistry::readable($client), 'The Client sees a report.');
        $this->assertNull(ReportRegistry::default($client), 'The Client has a default report.');

        // The default is the first readable report, in the registry's order.
        $this->assertSame('vendor', ReportRegistry::default($staff));
        $this->assertSame('event', ReportRegistry::default($manager));

        // The key's module and title are the registry's own map.
        $this->assertSame(Module::Event, ReportRegistry::module('event'));
        $this->assertSame(Module::Vendor, ReportRegistry::module('vendor'));
        $this->assertSame(Module::Budgeting, ReportRegistry::module('budgeting'));

        $this->assertSame(['id' => 'Laporan Event', 'en' => 'Event report'], ReportRegistry::title('event'));
        $this->assertSame(['id' => 'Laporan Vendor', 'en' => 'Vendor report'], ReportRegistry::title('vendor'));
        $this->assertSame(['id' => 'Laporan Anggaran', 'en' => 'Budgeting report'], ReportRegistry::title('budgeting'));

        // One key, one builder: the registry is the only place a report key
        // becomes a reading.
        $filters = ReportFilters::fromRequest('event', Request::create('/reports'));

        $this->assertInstanceOf(EventReport::class, ReportRegistry::make('event', $filters));
        $this->assertInstanceOf(VendorReport::class, ReportRegistry::make('vendor', $filters));
        $this->assertInstanceOf(BudgetingReport::class, ReportRegistry::make('budgeting', $filters));
    }

    public function test_an_unknown_filter_value_is_ignored(): void
    {
        $event = Event::factory()->create();
        Vendor::factory()->create();

        // The line hangs off that event, so the report counts one event and
        // not the one the factory would have created for itself.
        BudgetEvent::factory()->create(['event_id' => $event->id]);

        // A crafted query string: an unknown enum, an array where a scalar is
        // expected, a word where a date belongs, a page below one and a
        // negative page. The screen must render it.
        $request = Request::create('/reports?status=wat&event%5B%5D=1&from=kemarin&page=0&relasi_page=-3');

        $eventFilters = ReportFilters::fromRequest('event', $request);

        $this->assertNull($eventFilters->status, 'An unknown status was accepted as a filter.');
        $this->assertNull($eventFilters->from, 'A word was accepted as a date.');
        $this->assertNull($eventFilters->page, 'A page below one was accepted.');

        $vendorFilters = ReportFilters::fromRequest('vendor', $request);

        $this->assertNull($vendorFilters->event, 'An array was accepted as an event id.');
        $this->assertNull($vendorFilters->relasi_page, 'A negative page was accepted.');

        $budgetFilters = ReportFilters::fromRequest('budgeting', $request);

        $this->assertNull($budgetFilters->event, 'An array was accepted as an event id.');

        // Every filter is off, so every row is still shown.
        $this->assertSame(1, (new EventReport($eventFilters))->total(), 'The crafted query string narrowed the event report.');
        $this->assertSame(1, (new VendorReport($vendorFilters))->vendors()->total(), 'The crafted query string narrowed the vendor register.');
        $this->assertSame(1, (new BudgetingReport($budgetFilters))->rows()->total(), 'The crafted query string narrowed the budgeting report.');
    }

    public function test_a_date_filter_rejects_an_impossible_date(): void
    {
        // `2026-02-31` is not a day: a `<input type="date">` cannot submit
        // it, but a crafted query string can.
        $impossible = ReportFilters::fromRequest('event', Request::create('/reports?from=2026-02-31'));

        $this->assertNull($impossible->from, 'An impossible date was accepted as a filter.');

        $real = ReportFilters::fromRequest('event', Request::create('/reports?from=2026-02-28'));

        $this->assertSame('2026-02-28', $real->from, 'A real date was refused as a filter.');

        $shaped = ReportFilters::fromRequest('event', Request::create('/reports?from=28-02-2026'));

        $this->assertNull($shaped->from, 'A date in another shape was accepted as a filter.');
    }

    public function test_the_event_report_orders_by_date_descending_then_id(): void
    {
        $first = Event::factory()->create(['tanggal_event' => '2026-01-01']);
        $later = Event::factory()->create(['tanggal_event' => '2026-03-01']);
        $sameDay = Event::factory()->create(['tanggal_event' => '2026-01-01']);

        $report = new EventReport(ReportFilters::fromRequest('event', Request::create('/reports')));

        // The newest first, and the newest id first among the same date: the
        // order must be stable across pages.
        $this->assertSame(
            [$later->id, $sameDay->id, $first->id],
            $report->rows()->getCollection()->pluck('id')->all(),
            'The event report is not ordered by date descending, then id.',
        );
    }

    public function test_the_event_report_counts_events_per_status(): void
    {
        Event::factory()->create(['status_event' => EventStatus::DalamPersiapan]);
        Event::factory()->create(['status_event' => EventStatus::DalamPersiapan]);

        $report = new EventReport(ReportFilters::fromRequest('event', Request::create('/reports')));

        $summary = $report->statusSummary();

        // Every status of the enum, in the enum's order, zeros included: a
        // distribution with a missing row reads as a bug.
        $this->assertCount(5, $summary, 'The summary does not carry all five statuses.');
        $this->assertSame(EventStatus::cases(), array_column($summary, 'status'), 'The summary is not in the enum\'s order.');

        $counts = [];

        foreach ($summary as $entry) {
            $counts[$entry['status']->value] = $entry['count'];
        }

        $this->assertSame(0, $counts[EventStatus::Direncanakan->value], 'The planned status carries a count of its own.');
        $this->assertSame(2, $counts[EventStatus::DalamPersiapan->value], 'The preparing status does not carry its count.');
        $this->assertSame(0, $counts[EventStatus::Berlangsung->value], 'The running status carries a count of its own.');

        $this->assertSame(2, $report->total(), 'The total does not match the counted events.');
    }

    public function test_the_event_report_filters_by_period_and_status(): void
    {
        $planned = Event::factory()->create([
            'status_event' => EventStatus::Direncanakan,
            'tanggal_event' => '2026-01-10',
        ]);

        $preparing = Event::factory()->create([
            'status_event' => EventStatus::DalamPersiapan,
            'tanggal_event' => '2026-05-10',
        ]);

        $plannedInPeriod = Event::factory()->create([
            'status_event' => EventStatus::Direncanakan,
            'tanggal_event' => '2026-03-15',
        ]);

        $byStatus = new EventReport(ReportFilters::fromRequest('event', Request::create('/reports?status=Direncanakan')));

        $this->assertSame(2, $byStatus->total(), 'The status filter did not narrow the report.');

        $byPeriod = new EventReport(ReportFilters::fromRequest('event', Request::create('/reports?from=2026-02-01&to=2026-06-30')));

        $this->assertSame(2, $byPeriod->total(), 'The period filter did not narrow the report.');

        // The two filters intersect: the event inside the period and of the
        // status is the only one both accept.
        $both = new EventReport(ReportFilters::fromRequest('event', Request::create('/reports?status=Direncanakan&from=2026-02-01&to=2026-06-30')));

        $this->assertSame(1, $both->total(), 'The status and the period do not intersect.');
        $this->assertSame(
            [$plannedInPeriod->id],
            $both->rows()->getCollection()->pluck('id')->all(),
            'The intersection is not the event both filters accept.',
        );

        $this->assertNotContains($planned->id, $both->rows()->getCollection()->pluck('id')->all());
        $this->assertNotContains($preparing->id, $both->rows()->getCollection()->pluck('id')->all());
    }

    public function test_the_vendor_report_orders_by_name_then_id(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'Bintang Tenda']);
        $first = Vendor::factory()->create(['nama_vendor' => 'Anggrek Dekorasi']);
        Vendor::factory()->create(['nama_vendor' => 'Bintang Tenda']);

        $report = new VendorReport(ReportFilters::fromRequest('vendor', Request::create('/reports')));

        // A directory: the name, then the id for two vendors of one name.
        $names = $report->vendors()->getCollection()->pluck('nama_vendor')->all();

        $this->assertSame('Anggrek Dekorasi', $names[0], 'The register is not ordered by name.');
        $this->assertSame('Bintang Tenda', $names[1]);
        $this->assertSame('Bintang Tenda', $names[2]);

        $ids = $report->vendors()->getCollection()->pluck('id')->all();

        $this->assertLessThan($ids[2], $ids[1], 'Two vendors of one name are not ordered by id.');
        $this->assertSame($first->id, $ids[0]);
    }

    public function test_the_vendor_report_filters_by_type_status_and_event(): void
    {
        $event = Event::factory()->create();
        $other = Event::factory()->create();

        $tent = Vendor::factory()->create([
            'nama_vendor' => 'Tenda Utama',
            'jenis_vendor' => 'Tenda',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        Vendor::factory()->create([
            'nama_vendor' => 'Konsumsi Kita',
            'jenis_vendor' => 'Konsumsi',
            'status_vendor' => VendorStatus::Nonaktif,
        ]);

        EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $tent->id,
        ]);

        EventVendor::factory()->create([
            'event_id' => $other->id,
            'vendor_id' => Vendor::query()->where('jenis_vendor', 'Konsumsi')->value('id'),
        ]);

        $byType = new VendorReport(ReportFilters::fromRequest('vendor', Request::create('/reports?jenis=Tenda')));

        $this->assertSame(1, $byType->vendors()->total(), 'The type filter did not narrow the register.');
        $this->assertSame('Tenda Utama', $byType->vendors()->getCollection()->first()->nama_vendor);

        // The service type is a column of the vendor table and not of the
        // relation table, so it narrows the register alone: the relations
        // are narrowed by the event.
        $this->assertSame(2, $byType->relations()->total(), 'The type filter narrowed the relations.');

        $byStatus = new VendorReport(ReportFilters::fromRequest('vendor', Request::create('/reports?status_vendor=Nonaktif')));

        $this->assertSame(1, $byStatus->vendors()->total(), 'The status filter did not narrow the register.');
        $this->assertSame('Konsumsi Kita', $byStatus->vendors()->getCollection()->first()->nama_vendor);

        $byEvent = new VendorReport(ReportFilters::fromRequest('vendor', Request::create('/reports?event='.$event->id)));

        // The register narrows through the relation: the vendor used on that
        // event, and no other.
        $this->assertSame(1, $byEvent->vendors()->total(), 'The event filter did not narrow the register.');
        $this->assertSame($tent->id, $byEvent->vendors()->getCollection()->first()->id);

        // The relations block narrows to that event's rows.
        $this->assertSame(1, $byEvent->relations()->total(), 'The event filter did not narrow the relations.');
        $this->assertSame($event->id, $byEvent->relations()->getCollection()->first()->event_id);

        $otherEvent = new VendorReport(ReportFilters::fromRequest('vendor', Request::create('/reports?event='.$other->id)));

        $this->assertSame(1, $otherEvent->vendors()->total(), 'The event filter did not narrow the register to that event.');
        $this->assertSame(1, $otherEvent->relations()->total(), 'The event filter did not narrow the relations to that event.');
    }

    public function test_the_vendor_report_lists_the_relations(): void
    {
        $relation = EventVendor::factory()->create();

        $report = new VendorReport(ReportFilters::fromRequest('vendor', Request::create('/reports')));

        $relations = $report->relations()->getCollection();

        $this->assertCount(1, $relations, 'The relations block does not hold the relation.');

        // The relation names its vendor and its need, and both are resolved
        // through the relations that keep the name after a deactivation.
        $this->assertTrue($relations[0]->relationLoaded('vendor'), 'The relation does not carry its vendor.');
        $this->assertTrue($relations[0]->relationLoaded('need'), 'The relation does not carry its need.');
        $this->assertTrue($relations[0]->relationLoaded('event'), 'The relation does not carry its event.');

        $this->assertSame($relation->vendor_id, $relations[0]->vendor->id);
        $this->assertSame($relation->kebutuhan_event_id, $relations[0]->need->id);
        $this->assertSame($relation->event_id, $relations[0]->event->id);
    }

    public function test_the_budgeting_report_reproduces_the_spec_example(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        // The specification's worked example (concept/07-budgeting.md:96-113):
        // five lines that add up to Rp10.000.000, Rp8.500.000 and Rp1.500.000.
        $lines = [
            ['Konsumsi', 2_000_000, 1_800_000],
            ['Dekorasi', 1_500_000, 1_400_000],
            ['Penyewaan Tenda', 3_000_000, 2_800_000],
            ['Sound System', 1_000_000, 900_000],
            ['Transportasi', 2_500_000, 1_600_000],
        ];

        foreach ($lines as [$kategori, $anggaran, $realisasi]) {
            $budget = BudgetEvent::factory()->for($event, 'event')->create([
                'nama_anggaran' => $kategori,
                'kategori_biaya' => $kategori,
                'anggaran' => $anggaran,
                'status_budget' => BudgetEventStatus::Disetujui,
            ]);

            Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => $realisasi]);
        }

        $report = new BudgetingReport(ReportFilters::fromRequest('budgeting', Request::create('/reports')));

        $summary = $report->summary();

        $this->assertInstanceOf(BudgetSummary::class, $summary, 'The summary is not the budget module\'s own summary.');
        $this->assertSame(10_000_000, $summary->anggaran, 'The total budget is not the specification\'s figure.');
        $this->assertSame(8_500_000, $summary->realisasi, 'The total realisation is not the specification\'s figure.');
        $this->assertSame(1_500_000, $summary->sisa(), 'The remaining amount is not the specification\'s figure.');
        $this->assertSame(850, $summary->usagePercentTenths(), 'The percentage is not the specification\'s figure.');
        $this->assertSame(BudgetLimitStatus::DalamBatas, $summary->statusBatas(), 'The limit status is not the specification\'s figure.');

        // The rendered percentage: a whole value drops its decimal (the
        // specification's own `85%`).
        $this->assertSame('85%', BudgetSummary::formatPercent($summary->usagePercentTenths()));

        // The line's own figures come from the budget module as well.
        $line = $report->line($report->rows()->getCollection()->first());

        $this->assertSame(
            ['anggaran' => 1_500_000, 'realisasi' => 1_400_000, 'sisa' => 100_000, 'tenths' => 933, 'batas' => BudgetLimitStatus::DalamBatas],
            $line,
            'The line\'s figures are not the specification\'s arithmetic.',
        );
    }

    public function test_a_rejected_line_is_rendered_but_outside_the_totals(): void
    {
        $event = Event::factory()->create();

        $approved = BudgetEvent::factory()->for($event, 'event')->create([
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        Pengeluaran::factory()->for($approved, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $rejected = BudgetEvent::factory()->for($event, 'event')->create([
            'anggaran' => 5_000_000,
            'status_budget' => BudgetEventStatus::Ditolak,
        ]);

        Pengeluaran::factory()->for($rejected, 'budgetEvent')->create(['jumlah' => 4_000_000]);

        $report = new BudgetingReport(ReportFilters::fromRequest('budgeting', Request::create('/reports')));

        // The refused line is still shown: the reader must see what was
        // refused.
        $this->assertCount(2, $report->rows()->getCollection(), 'The refused line is not rendered.');

        // But its money is outside the plan.
        $this->assertSame(10_000_000, $report->summary()->anggaran, 'The refused line is inside the total budget.');
        $this->assertSame(8_500_000, $report->summary()->realisasi, 'The refused line is inside the total realisation.');

        $this->assertTrue($report->hasRejectedLine(), 'The report does not know it holds a refused line.');

        $without = new BudgetingReport(ReportFilters::fromRequest('budgeting', Request::create('/reports?event=999')));

        $this->assertFalse($without->hasRejectedLine(), 'An empty report claims a refused line.');
    }

    public function test_the_summary_covers_the_whole_set_not_the_page(): void
    {
        $event = Event::factory()->create();

        BudgetEvent::factory()->count(30)->for($event, 'event')->create([
            'anggaran' => 1_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $report = new BudgetingReport(ReportFilters::fromRequest('budgeting', Request::create('/reports')));

        $this->assertCount(25, $report->rows()->getCollection(), 'The page does not hold 25 rows.');

        // Thirty lines, not the page's twenty-five: a total that moved
        // between page 1 and page 2 would be worse than none.
        $this->assertSame(30_000_000, $report->summary()->anggaran, 'The summary counts the page and not the whole filtered set.');
    }

    public function test_the_budgeting_report_filters_by_event_and_category(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        $other = Event::factory()->create(['nama_event' => 'Pameran Produk']);

        BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 2_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Konsumsi',
            'anggaran' => 1_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        BudgetEvent::factory()->for($other, 'event')->create([
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 5_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $byEvent = new BudgetingReport(ReportFilters::fromRequest('budgeting', Request::create('/reports?event='.$event->id)));

        $this->assertSame(2, $byEvent->rows()->total(), 'The event filter did not narrow the report.');
        $this->assertSame(3_000_000, $byEvent->summary()->anggaran, 'The summary did not move with the event filter.');

        $byCategory = new BudgetingReport(ReportFilters::fromRequest('budgeting', Request::create('/reports?kategori=Penyewaan')));

        $this->assertSame(2, $byCategory->rows()->total(), 'The category filter did not narrow the report.');
        $this->assertSame(7_000_000, $byCategory->summary()->anggaran, 'The summary did not move with the category filter.');

        $both = new BudgetingReport(ReportFilters::fromRequest('budgeting', Request::create('/reports?event='.$event->id.'&kategori=Penyewaan')));

        $this->assertSame(1, $both->rows()->total(), 'The event and the category do not intersect.');
        $this->assertSame(2_000_000, $both->summary()->anggaran, 'The summary did not move with both filters.');
    }
}
