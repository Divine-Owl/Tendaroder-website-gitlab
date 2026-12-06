<?php

namespace Tests\Feature\Reports;

use App\Enums\EventStatus;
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
 * The print view of every report (concept/08-reports-audit.md:28-34,
 * concept/pages/reports.md:63-70).
 *
 * The print view is the screen without the screen: the same rows, the same
 * figures, the whole filtered set rather than one page, and a stylesheet of
 * its own so the page prints on a machine where the asset build is absent.
 * The Owner's print view is the same view with the frozen figures and the
 * `?format=pdf` heading.
 *
 * Printing writes nothing: no audit row, no snapshot. The browser's print
 * dialog is the reader's own, and a GET that wrote on every preview would
 * flood the immutable record.
 */
class ReportPrintTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_the_event_print_view_renders_the_same_rows_as_the_screen_for_the_same_filters(): void
    {
        $manager = $this->manager();

        Event::factory()->create(['nama_event' => 'Seminar Teknologi', 'status_event' => EventStatus::Selesai]);
        Event::factory()->create(['nama_event' => 'Rapat Tahunan', 'status_event' => EventStatus::Selesai]);
        Event::factory()->create(['nama_event' => 'Pameran Vendor', 'status_event' => EventStatus::Direncanakan]);

        $response = $this->actingAs($manager)->get(route('reports.print', [
            'report' => 'event',
            'status' => EventStatus::Selesai->value,
        ]));

        $response->assertOk();

        $content = $response->getContent();

        $this->assertStringContainsString('Seminar Teknologi', $content, 'The print view does not show a matching event.');
        $this->assertStringContainsString('Rapat Tahunan', $content, 'The print view does not show a matching event.');
        $this->assertFalse(str_contains($content, 'Pameran Vendor'), 'The print view shows an event the filter excludes.');

        // The count is the filtered set's, not the page's.
        $this->assertStringContainsString('2 baris', $content, 'The print view does not count the filtered set.');
        $this->assertStringContainsString('2 rows', $content, 'The print view does not count the filtered set in English.');

        // The screen and the print agree: the same filter, the same rows.
        $screen = $this->actingAs($manager)->get(route('reports.index', [
            'report' => 'event',
            'status' => EventStatus::Selesai->value,
        ]));

        $screen->assertOk();

        $this->assertSame(
            $this->rows($screen->getContent()),
            $this->rows($content),
            'The print view does not render the same rows as the screen.',
        );
    }

    public function test_the_print_view_covers_the_whole_filtered_set_not_a_page(): void
    {
        $manager = $this->manager();

        Event::factory()->count(30)->create();

        $response = $this->actingAs($manager)->get(route('reports.print', ['report' => 'event']));

        $response->assertOk();

        $content = $response->getContent();

        $this->assertCount(
            30,
            $this->rows($content),
            'The print view does not hold the whole filtered set.',
        );

        $this->assertStringContainsString('30 baris', $content, 'The print view does not count the whole filtered set.');

        // A printed page has no navigation: the export is the whole set.
        $this->assertFalse(
            str_contains($content, 'Navigasi halaman'),
            'The print view carries the screen\'s pagination.',
        );
        $this->assertFalse(
            str_contains($content, 'Berikutnya'),
            'The print view carries the screen\'s pagination.',
        );
    }

    public function test_the_print_view_carries_its_own_print_stylesheet_and_loads_no_asset_build(): void
    {
        $manager = $this->manager();

        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $response = $this->actingAs($manager)->get(route('reports.print', ['report' => 'event']));

        $response->assertOk();

        $content = $response->getContent();

        $this->assertStringContainsString('@media print', $content, 'The print view has no print media rule.');
        $this->assertStringContainsString('@page', $content, 'The print view has no page rule.');
        $this->assertStringContainsString('size: A4', $content, 'The print view does not name its paper size.');

        // The print view works without the asset build: it carries no
        // `@vite` and no manifest of its own.
        $this->assertFalse(str_contains($content, '@vite'), 'The print view loads the asset build.');
        $this->assertFalse(str_contains($content, 'build/manifest'), 'The print view checks the asset build.');
    }

    public function test_the_print_view_names_the_applied_filters(): void
    {
        $manager = $this->manager();

        Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'status_event' => EventStatus::Selesai,
            'tanggal_event' => '2026-10-15',
        ]);

        $filtered = $this->actingAs($manager)->get(route('reports.print', [
            'report' => 'event',
            'status' => EventStatus::Selesai->value,
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]));

        $filtered->assertOk();

        $content = $filtered->getContent();

        $this->assertStringContainsString('status Selesai', $content, 'The filter line does not name the status filter.');
        $this->assertStringContainsString(
            '2026-10-01 – 2026-10-31',
            $content,
            'The filter line does not name the period filter.',
        );

        $unfiltered = $this->actingAs($manager)->get(route('reports.print', ['report' => 'event']));

        $unfiltered->assertOk();

        $this->assertStringContainsString(
            'Tanpa filter.',
            $unfiltered->getContent(),
            'The print view does not say that no filter is set.',
        );
        $this->assertStringContainsString(
            'No filter.',
            $unfiltered->getContent(),
            'The print view does not say that no filter is set in English.',
        );
    }

    public function test_the_vendor_print_view_renders_both_blocks(): void
    {
        $manager = $this->manager();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Tenda Panggung',
        ]);

        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'Tenda Utama',
            'jenis_vendor' => 'Tenda',
        ]);

        EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $response = $this->actingAs($manager)->get(route('reports.print', ['report' => 'vendor']));

        $response->assertOk();

        $content = $response->getContent();

        $headers = $this->headers($content);

        $this->assertSame(
            ['ID', 'Nama', 'Jenis Layanan', 'Alamat', 'Kontak', 'Status'],
            array_slice($headers, 0, 6),
            'The print view does not carry the register\'s six columns.',
        );

        $this->assertSame(
            ['Vendor', 'Jenis Layanan', 'Event', 'Kebutuhan', 'Status'],
            array_slice($headers, 6, 5),
            'The print view does not carry the relations\' five columns.',
        );

        $this->assertCount(11, $headers, 'The print view carries columns that belong to neither block.');

        // Both blocks carry their rows.
        $this->assertStringContainsString('Tenda Utama', $content, 'The register block does not carry its row.');
        $this->assertStringContainsString('Tenda Panggung', $content, 'The relations block does not carry its row.');
        $this->assertStringContainsString('Seminar Teknologi', $content, 'The relations block does not name its event.');
    }

    public function test_the_budgeting_print_view_renders_the_trailer_and_the_double_rule(): void
    {
        $manager = $this->manager();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $response = $this->actingAs($manager)->get(route('reports.print', ['report' => 'budgeting']));

        $response->assertOk();

        $content = $response->getContent();

        $this->assertStringContainsString('Rp10.000.000', $content, 'The trailer does not total the budget.');
        $this->assertStringContainsString('Rp8.500.000', $content, 'The trailer does not total the realisation.');
        $this->assertStringContainsString('Rp1.500.000', $content, 'The trailer does not total the remaining.');
        $this->assertStringContainsString('85%', $content, 'The trailer does not total the percentage.');
        $this->assertStringContainsString('Dalam Batas', $content, 'The trailer does not carry the limit status.');

        // The double rule sits above the total row.
        $this->assertStringContainsString('double-rule', $content, 'The trailer has no double rule.');
    }

    public function test_the_pdf_flag_changes_the_heading_and_adds_the_instruction(): void
    {
        $owner = $this->owner();

        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $response = $this->actingAs($owner)->get(route('owner.reports.print', [
            'report' => 'budgeting',
            'format' => 'pdf',
        ]));

        $response->assertOk();

        $content = $response->getContent();

        $this->assertStringContainsString(
            'Laporan Anggaran (PDF)',
            $content,
            'The PDF heading does not carry the PDF mark in Indonesian.',
        );
        $this->assertStringContainsString(
            'Budgeting report (PDF)',
            $content,
            'The PDF heading does not carry the PDF mark in English.',
        );

        $this->assertStringContainsString(
            'Simpan sebagai PDF melalui dialog cetak.',
            $content,
            'The PDF view has no Indonesian instruction.',
        );
        $this->assertStringContainsString(
            'Save as PDF from the print dialog.',
            $content,
            'The PDF view has no English instruction.',
        );
    }

    public function test_the_pdf_flag_is_ignored_on_the_operational_print_view(): void
    {
        $manager = $this->manager();

        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $response = $this->actingAs($manager)->get(route('reports.print', [
            'report' => 'event',
            'format' => 'pdf',
        ]));

        $response->assertOk();

        $content = $response->getContent();

        $this->assertFalse(str_contains($content, '(PDF)'), 'The operational print view honours the PDF flag.');
        $this->assertFalse(
            str_contains($content, 'Simpan sebagai PDF'),
            'The operational print view carries the PDF instruction.',
        );
    }

    public function test_the_owner_print_view_renders_the_frozen_figures_and_the_variance(): void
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

        // An expense lands after the approval: the frozen figures do not
        // move, and the variance says what did.
        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 500_000]);

        $response = $this->actingAs($owner)->get(route('owner.reports.print', ['report' => 'budgeting']));

        $response->assertOk();

        $content = $response->getContent();

        $row = $this->rowContaining($content, 'Penyewaan Tenda');

        $this->assertStringContainsString('Rp10.000.000', $row, 'The frozen budget is not the approved one.');
        $this->assertStringContainsString('Rp8.500.000', $row, 'The frozen realisation is not the approved one.');
        $this->assertStringContainsString('Rp1.500.000', $row, 'The frozen remaining is not the approved one.');

        $variance = $this->lastCell($row);

        $this->assertStringContainsString('-Rp500.000', $variance, 'The variance does not report the later expense.');
        $this->assertStringContainsString('text-rust', $variance, 'A non-zero variance is not in the rust tone.');
    }

    public function test_the_owner_print_view_names_the_snapshot_cutoff(): void
    {
        $owner = $this->owner();

        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $cut = $this->actingAs($owner)->get(route('owner.reports.print', [
            'report' => 'budgeting',
            'as_of' => '2026-10-20',
        ]));

        $cut->assertOk();

        $content = $cut->getContent();

        $this->assertStringContainsString(
            'Snapshot per 2026-10-20',
            $content,
            'The print view does not name the cutoff in Indonesian.',
        );
        $this->assertStringContainsString(
            'Snapshot as of 2026-10-20',
            $content,
            'The print view does not name the cutoff in English.',
        );

        $latest = $this->actingAs($owner)->get(route('owner.reports.print', ['report' => 'budgeting']));

        $latest->assertOk();

        $this->assertStringContainsString(
            'Snapshot terbaru',
            $latest->getContent(),
            'The print view does not say that the reading is the latest one.',
        );
        $this->assertStringContainsString(
            'Latest snapshot',
            $latest->getContent(),
            'The print view does not say that the reading is the latest one in English.',
        );
    }

    public function test_the_operational_print_view_refuses_a_module_the_account_cannot_read(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => ['event' => ['read' => true, 'write' => false]],
        ]);

        $this->actingAs($staff)
            ->get(route('reports.print', ['report' => 'budgeting']))
            ->assertForbidden();
    }

    public function test_the_owner_print_view_refuses_every_other_role(): void
    {
        // A guest is sent to the sign-in screen, not refused.
        $this->get(route('owner.reports.print'))->assertRedirect(route('login'));

        foreach ([Role::Manager, Role::Staff, Role::WebManager, Role::Client] as $role) {
            $account = User::factory()->create(['peran' => $role]);

            $this->actingAs($account)
                ->get(route('owner.reports.print', ['report' => 'event']))
                ->assertForbidden();
        }
    }

    public function test_printing_writes_no_audit_row(): void
    {
        $manager = $this->manager();
        $owner = $this->owner();

        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $audits = AuditLog::query()->count();
        $snapshots = ApprovalSnapshot::query()->count();

        foreach ([null, 'pdf'] as $format) {
            $operational = ['report' => 'event'];

            if ($format !== null) {
                $operational['format'] = $format;
            }

            $this->actingAs($manager)
                ->get(route('reports.print', $operational))
                ->assertOk();

            $frozen = ['report' => 'budgeting'];

            if ($format !== null) {
                $frozen['format'] = $format;
            }

            $this->actingAs($owner)
                ->get(route('owner.reports.print', $frozen))
                ->assertOk();
        }

        $this->assertSame(
            $audits,
            AuditLog::query()->count(),
            'Printing wrote an audit row.',
        );

        $this->assertSame(
            $snapshots,
            ApprovalSnapshot::query()->count(),
            'Printing froze something.',
        );
    }

    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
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
     * The response body with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
    }

    /**
     * The text of a rendered fragment, with its markup and its whitespace
     * stripped.
     */
    private function text(string $markup): string
    {
        return trim((string) preg_replace('/\s+/', ' ', strip_tags($markup)));
    }

    /**
     * The rendered table headers, in column order.
     *
     * @return list<string>
     */
    private function headers(string $content): array
    {
        preg_match_all('/<th[^>]*>(.*?)<\/th>/s', $this->html($content), $matches);

        return array_map($this->text(...), $matches[1] ?? []);
    }

    /**
     * The rendered body rows of every table, one string of text per row.
     *
     * @return list<string>
     */
    private function rows(string $content): array
    {
        preg_match_all('/<tbody>(.*?)<\/tbody>/s', $this->html($content), $tables);

        $rows = [];

        foreach ($tables[1] ?? [] as $table) {
            preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $table, $matches);

            foreach ($matches[1] ?? [] as $row) {
                $rows[] = $this->text($row);
            }
        }

        return $rows;
    }

    /**
     * The markup of the one row that carries a given text.
     */
    private function rowContaining(string $content, string $needle): string
    {
        preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $this->html($content), $matches);

        foreach ($matches[1] ?? [] as $row) {
            if (str_contains($this->text($row), $needle)) {
                return $row;
            }
        }

        $this->fail("No rendered row carries [{$needle}].");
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
     * The last cell of a row — the variance column.
     */
    private function lastCell(string $row): string
    {
        $cells = $this->cells($row);

        return (string) end($cells);
    }
}
