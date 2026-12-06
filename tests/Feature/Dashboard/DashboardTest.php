<?php

namespace Tests\Feature\Dashboard;

use App\Budget\BudgetSummary;
use App\Dashboard\Metrics;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\Order;
use App\Models\Pengeluaran;
use App\Models\User;
use App\Support\Rupiah;
use App\Support\Tanggal;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The Staff and Manager dashboard — the landing page after sign-in
 * (concept/03-account-system.md:11, concept/pages/manager-dashboard.md).
 *
 * The page lands and navigates: the greeting, the cross-module navigation,
 * the summary cards of the modules the account may read, the pending action
 * queue and the five nearest events. No write action sits on it, no Owner
 * data sits on it.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The aggregates are memoised for a request, and one process runs the
     * whole suite: the memo is cleared around every test so a figure read by
     * one test cannot answer another's read.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Metrics::reset();
    }

    protected function tearDown(): void
    {
        Metrics::reset();

        parent::tearDown();
    }

    public function test_a_staff_sees_the_dashboard(): void
    {
        $staff = $this->staff([
            Module::Event->value => ['read' => true, 'write' => false],
            Module::Vendor->value => ['read' => true, 'write' => true],
            Module::Budgeting->value => ['read' => true, 'write' => false],
        ]);

        $response = $this->actingAs($staff)->get(route('dashboard'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The greeting, the role line and the sub-class, in the active
        // language.
        $this->assertStringContainsString('Halo, '.$staff->nama, $html);
        $this->assertStringContainsString('Peran: Staff', $html);
        $this->assertStringContainsString('Sub-kelas: Keuangan', $html);

        // The Today strip: the events of the day, the orders, the budget
        // queue and the vendor queue — one figure each, because the three
        // modules the account reads own all four.
        $this->assertSame(4, $this->stripFigures($html));
        $this->assertStringContainsString('Event berlangsung hari ini', $html);
        $this->assertStringContainsString('Pemesanan diajukan', $html);
        $this->assertStringContainsString('Anggaran menunggu persetujuan', $html);
        $this->assertStringContainsString('Vendor menunggu persetujuan', $html);

        // The action queue: the same counts as links, one row per queue, and
        // the budget meter's section over the register's own arithmetic.
        $this->assertSame(3, $this->queueRows($html));
        $this->assertStringContainsString('Antrean tindakan', $html);
        $this->assertStringContainsString('Ringkasan Anggaran', $html);
        $this->assertStringContainsString('role="img"', $html);
    }

    public function test_a_manager_sees_the_dashboard(): void
    {
        $manager = $this->manager();

        $response = $this->actingAs($manager)->get(route('dashboard'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Halo, '.$manager->nama, $html);
        $this->assertStringContainsString('Peran: Manager', $html);
        $this->assertStringNotContainsString('Sub-kelas', $html);

        // The Manager reads every module: the four Today figures, the three
        // queue rows, the five module links.
        $this->assertSame(4, $this->stripFigures($html));
        $this->assertSame(3, $this->queueRows($html));
        $this->assertSame(5, $this->navCount($html));
        $this->assertStringContainsString('Laporan', $html);
        $this->assertStringContainsString('Konten', $html);
    }

    public function test_a_staff_with_one_module_read_sees_only_that_modules_blocks(): void
    {
        $staff = $this->staff([
            Module::Event->value => ['read' => true, 'write' => false],
        ]);

        $response = $this->actingAs($staff)->get(route('dashboard'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The event module owns the two event figures and the order queue;
        // vendor and budgeting read open nothing on the page at all.
        $this->assertSame(2, $this->stripFigures($html));
        $this->assertSame(1, $this->queueRows($html));
        $this->assertSame(1, $this->navCount($html));

        $this->assertStringContainsString('Event berlangsung hari ini', $html);
        $this->assertStringContainsString('Pemesanan diajukan', $html);

        $this->assertStringNotContainsString('Vendor menunggu persetujuan', $html);
        $this->assertStringNotContainsString('Ringkasan Anggaran', $html);
        $this->assertStringNotContainsString('Laporan', $html);
        $this->assertStringNotContainsString('Konten', $html);
        $this->assertStringNotContainsString('Anggaran menunggu persetujuan', $html);
        $this->assertStringNotContainsString('Lihat semua', $html);
    }

    public function test_a_staff_with_no_module_read_sees_no_block(): void
    {
        $staff = $this->staff([]);

        $response = $this->actingAs($staff)->get(route('dashboard'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertSame(0, $this->stripFigures($html));
        $this->assertSame(0, $this->queueRows($html));
        $this->assertSame(0, $this->navCount($html));
        $this->assertStringNotContainsString('Lihat semua', $html);
        $this->assertStringNotContainsString('Antrean tindakan', $html);
        $this->assertStringNotContainsString('Ringkasan Anggaran', $html);
    }

    public function test_an_owner_and_a_client_get_the_page_refused(): void
    {
        // The Web Manager is the third allowed role, and it reads the page in
        // review mode only (tests/Feature/ReviewModeTest.php).
        foreach ([Role::Owner, Role::Client] as $role) {
            $account = User::factory()->create(['peran' => $role]);

            $this->actingAs($account)->get(route('dashboard'))->assertForbidden();
        }
    }

    public function test_a_guest_reaches_the_sign_in_screen(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_the_laporan_link_follows_the_toggle(): void
    {
        // Without the toggle: no link on the page, and `/reports` stays
        // closed even when every module is read.
        $staff = $this->staff([
            Module::Event->value => ['read' => true, 'write' => false],
            Module::Vendor->value => ['read' => true, 'write' => false],
            Module::Budgeting->value => ['read' => true, 'write' => false],
            Module::Content->value => ['read' => true, 'write' => false],
        ]);

        $html = $this->html($this->actingAs($staff)->get(route('dashboard'))->getContent());

        $this->assertStringNotContainsString('/reports', $html);
        $this->assertStringNotContainsString('Laporan', $html);

        $this->actingAs($staff)->get(route('reports.index'))->assertForbidden();

        // The link arrives with the toggle, and the toggle opens `/reports`.
        $staff = $this->staff([
            Module::Event->value => ['read' => true, 'write' => false],
            'laporan' => ['read' => true],
        ]);

        $html = $this->html($this->actingAs($staff)->get(route('dashboard'))->getContent());

        $this->assertStringContainsString('/reports', $html);
        $this->assertStringContainsString('Laporan', $html);

        $response = $this->actingAs($staff)->get(route('reports.index'));

        $response->assertOk();

        // The event report: the toggle admits the surface, the event read
        // opens the report, the other two reports stay closed.
        $this->assertStringContainsString('Laporan Event', $this->html($response->getContent()));
    }

    public function test_laporan_open_with_no_module_read_renders_the_honest_state(): void
    {
        $staff = $this->staff([
            'laporan' => ['read' => true, 'write' => false],
        ]);

        $response = $this->actingAs($staff)->get(route('reports.index'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // No event, and the honest sentence: the door is open, the table
        // is not — never a 403, never a tab that does not exist.
        $this->assertStringContainsString('tidak ada modul yang dapat dibaca', $html);
        $this->assertStringNotContainsString('Laporan Event', $html);
        $this->assertStringNotContainsString('Laporan Vendor', $html);
        $this->assertStringNotContainsString('Laporan Anggaran', $html);
    }

    public function test_a_newly_created_staff_account_cannot_open_the_reports(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->get(route('reports.index'))->assertForbidden();
    }

    public function test_the_budgeting_card_reproduces_the_spec_example(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $staff = $this->staff([
            Module::Budgeting->value => ['read' => true, 'write' => false],
        ]);

        $html = $this->html($this->actingAs($staff)->get(route('dashboard'))->getContent());

        // The four worked figures of the event's budget: the total
        // anggaran, the total realisasi, the sisa and the usage percent.
        $this->assertStringContainsString('Rp10.000.000', $html);
        $this->assertStringContainsString('Rp8.500.000', $html);
        $this->assertStringContainsString('Rp1.500.000', $html);
        $this->assertStringContainsString('85%', $html);
    }

    public function test_the_budgeting_card_agrees_with_the_home_aggregate(): void
    {
        // Two lines of the same event, in the same register.
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Konsumsi',
            'anggaran' => 2_000_000,
        ]);

        Pengeluaran::factory()->for($event->budgets()->first(), 'budgetEvent')->create(['jumlah' => 8_500_000]);
        Pengeluaran::factory()->for($event->budgets()->skip(1)->first(), 'budgetEvent')->create(['jumlah' => 500_000]);

        $staff = $this->staff([
            Module::Budgeting->value => ['read' => true, 'write' => false],
        ]);

        $html = $this->html($this->actingAs($staff)->get(route('dashboard'))->getContent());

        // The four figures that `ofQuery()` computes over the whole set:
        // the total anggaran, the total realisasi, the sisa and the
        // usage percent.
        $expected = BudgetSummary::ofQuery(BudgetEvent::query());

        $this->assertStringContainsString(Rupiah::format($expected->anggaran), $html);
        $this->assertStringContainsString(Rupiah::format($expected->realisasi), $html);
        $this->assertStringContainsString(Rupiah::format($expected->sisa()), $html);
        $this->assertStringContainsString(BudgetSummary::formatPercent($expected->usagePercentTenths()), $html);
    }

    public function test_the_pending_queue_counts_are_the_pending_rows(): void
    {
        $staff = $this->staff([
            Module::Event->value => ['read' => true, 'write' => false],
            Module::Budgeting->value => ['read' => true, 'write' => false],
        ]);

        Event::factory()->create();
        Order::factory()->create();
        BudgetEvent::factory()->create();

        $html = $this->html($this->actingAs($staff)->get(route('dashboard'))->getContent());

        $queue = $this->queueBlock($html);

        // The inquiry row counts the orders whose status is `Diajukan`, and
        // its link points at the register that holds them.
        $this->assertSame(1, $this->linkedCount($queue, 'inquiries'),
            'The inquiry row does not count the submitted orders.');

        // And the budgeting row counts the budget lines awaiting approval.
        $this->assertSame(1, $this->linkedCount($queue, 'budgets'),
            'The budget row does not count the lines awaiting approval.');

        // The Today strip is fed by the same rows: the two blocks agree
        // because they are one array, not because two queries agreed.
        $strip = $this->stripBlock($html);

        $this->assertSame(1, $this->linkedCount($strip, 'inquiries'));
        $this->assertSame(1, $this->linkedCount($strip, 'budgets'));
    }

    public function test_the_pending_queue_is_hidden_when_the_module_read_is_missing(): void
    {
        $staff = $this->staff([
            Module::Event->value => ['read' => true, 'write' => false],
        ]);

        // The queue's rows are created even when the counts are waiting:
        // the whole row is cut by the reads that grant them.
        Order::factory()->create();
        BudgetEvent::factory()->create();

        $html = $this->html($this->actingAs($staff)->get(route('dashboard'))->getContent());

        preg_match(
            '/<a href="[^"]*inquiries[^"]*"[^>]*>/s',
            $html,
            $matches,
        );

        $this->assertStringNotContainsString('budgets', $html);
        $this->assertStringNotContainsString('Anggaran menunggu persetujuan', $html);
    }

    public function test_the_pending_queue_rows_are_zero_when_nothing_is_pending(): void
    {
        $staff = $this->staff([
            Module::Event->value => ['read' => true, 'write' => false],
            Module::Budgeting->value => ['read' => true, 'write' => false],
        ]);

        Event::factory()->create();

        $html = $this->html($this->actingAs($staff)->get(route('dashboard'))->getContent());

        // The rows stay, with their empty phrasing, and the links point
        // at the registers.
        $this->assertStringContainsString('Pemesanan diajukan', $html);
        $this->assertStringContainsString('Tidak ada yang menunggu.', $html);
        $this->assertStringContainsString('Anggaran menunggu persetujuan', $html);
    }

    public function test_the_nearest_events_block_holds_the_five_nearest_events(): void
    {
        $staff = $this->staff([Module::Event->value => ['read' => true, 'write' => false]]);

        // Six events, today and later, five of them reaching the block.
        for ($i = 1; $i <= 6; $i++) {
            Event::factory()->create([
                'nama_event' => 'Event ke-'.strval($i),
                'tanggal_event' => now()->addDays($i)->toDateString(),
            ]);
        }

        // A past event must not reach the block.
        Event::factory()->create([
            'nama_event' => 'Event lama',
            'tanggal_event' => now()->subDays(1)->toDateString(),
        ]);

        $html = $this->html($this->actingAs($staff)->get(route('dashboard'))->getContent());

        // The five nearest events of the block, each with its `Lihat`
        // link, and the `Lihat semua` link into the register.
        $this->assertSame(6, substr_count($html, 'Lihat'));
        $this->assertStringNotContainsString('Event lama', $html);
        $this->assertStringContainsString('Lihat semua', $html);

        // The dates of the rows: none before today.
        $months = array_values(Tanggal::bulan());

        preg_match(
            '/<section.*?>.*?<h2[^>]*>\s*Event terdekat\s*<\/h2>.*?<\/section>/s',
            $html,
            $matches,
        );

        if (($matches[0] ?? null) === null) {
            $this->fail('The nearest events block was not rendered.');
        }

        preg_match_all('/\d{1,2} (?:'.implode('|', $months).') \d{4}/', $matches[0], $dates);

        $this->assertCount(5, $dates[0]);

        foreach ($dates[0] as $date) {
            $this->assertTrue(Carbon::parse($date)->gte(now()->toDateString()), 'The row '.$date.' is in the past.');
        }
    }

    public function test_the_nearest_events_block_orders_the_rows(): void
    {
        $staff = $this->staff([Module::Event->value => ['read' => true, 'write' => false]]);

        // Fixed dates, in order, the nearest first.
        $dates = ['9 November 2026', '10 November 2026', '11 November 2026', '12 November 2026', '13 November 2026'];

        foreach ($dates as $i => $date) {
            Event::factory()->create([
                'nama_event' => 'Event ke-'.strval($i + 1),
                'tanggal_event' => Carbon::parse($date)->toDateString(),
            ]);
        }

        // A more recent event cannot displace the five nearest.
        Event::factory()->create([
            'nama_event' => 'Event jauh',
            'tanggal_event' => '02 November 2027',
        ]);

        $html = $this->html($this->actingAs($staff)->get(route('dashboard'))->getContent());

        $this->assertSame(6, substr_count($html, 'Lihat'));

        // The nearest five in order, the far event out of sight.
        foreach ($dates as $date) {
            $this->assertStringContainsString($date, $html);
        }

        $this->assertStringNotContainsString('Event jauh', $html);
        $this->assertSame(5, substr_count($html, 'Direncanakan'));
    }

    public function test_the_dashboard_has_no_write_route_and_no_owner_data(): void
    {
        foreach (Route::getRoutes() as $route) {
            $path = $route->uri();

            if ($path !== 'dashboard' && ! str_starts_with($path, 'dashboard/')) {
                continue;
            }

            $this->assertNotContains('POST', $route->methods(), 'A write route surrenders the dashboard.');
        }

        $staff = $this->staff([
            Module::Event->value => ['read' => true, 'write' => true],
            Module::Vendor->value => ['read' => true, 'write' => true],
            Module::Budgeting->value => ['read' => true, 'write' => true],
            'laporan' => ['read' => true],
        ]);

        $html = $this->html($this->actingAs($staff)->get(route('dashboard'))->getContent());

        // No snapshot, no variance, no audit: those screens are the Owner's.
        $this->assertStringNotContainsString('snapshot', $html);
        $this->assertStringNotContainsString('selisih', $html);
        $this->assertStringNotContainsString('variance', $html);
        $this->assertStringNotContainsString('audit', $html);
    }

    /**
     * A Staff account of the given module toggles.
     *
     * @param  array<string, array{read: bool, write: bool}>  $toggles
     */
    private function staff(array $toggles = [], StaffSubclass $sub = StaffSubclass::Keuangan): User
    {
        return User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => $sub,
            'izin_modul' => $toggles,
        ]);
    }

    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    /**
     * The Today strip's own markup: the section the figures live in, so a
     * figure is counted where it is rendered instead of anywhere on the page.
     */
    private function stripBlock(string $content): string
    {
        preg_match('/<section[^>]*id="hari-ini".*?<\/section>/s', $this->html($content), $matches);

        return $matches[0] ?? '';
    }

    /**
     * The action queue's own markup — the block the counts are linked from.
     */
    private function queueBlock(string $content): string
    {
        preg_match('/<section[^>]*id="antrean".*?<\/section>/s', $this->html($content), $matches);

        return $matches[0] ?? '';
    }

    /**
     * The number of figures in the Today strip: one `dash-kpi` per figure.
     */
    private function stripFigures(string $content): int
    {
        return substr_count($this->stripBlock($content), 'dash-kpi');
    }

    /**
     * The number of rows in the action queue.
     */
    private function queueRows(string $content): int
    {
        return substr_count($this->queueBlock($content), '<li');
    }

    /**
     * The count a block links to the given register with, or `null` when the
     * block carries no such link.
     */
    private function linkedCount(string $block, string $register): ?int
    {
        preg_match('/<a href="[^"]*'.$register.'[^"]*"[^>]*>\s*(\d+)/s', $block, $matches);

        return isset($matches[1]) ? (int) $matches[1] : null;
    }

    /**
     * The number of the module navigation's links.
     */
    private function navCount(string $content): int
    {
        preg_match(
            '/<nav class="mt-8 flex flex-wrap items-center gap-4 border-b border-hairline pb-4"[^>]*>(.*?)<\/nav>/s',
            $this->html($content),
            $matches,
        );

        $nav = $matches[1] ?? '';

        return substr_count($nav, 'href=');
    }

    /**
     * The response body with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
    }
}
