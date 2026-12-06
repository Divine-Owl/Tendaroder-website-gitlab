<?php

namespace Tests\Feature\Reports;

use App\Enums\EventStatus;
use App\Enums\Role;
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
 * The CSV exports of every report (concept/08-reports-audit.md:28-34,
 * concept/pages/reports.md:63-70).
 *
 * The export is the whole filtered set, never one page, and it is exactly
 * what the screen shows: the same rows, the same figures, the same order.
 * The file is semicolon-delimited with a UTF-8 BOM, so it opens in
 * Indonesian Excel, and its money cells are bare integers, so a spreadsheet
 * can still sum them.
 *
 * Each file writes exactly one `ekspor` audit row, before the stream starts:
 * a stream that aborts early would leave no record at all.
 */
class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The export's own date is the file's name, so the tests name a day.
        Carbon::setTestNow(Carbon::parse('2026-10-27 09:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_the_event_csv_starts_with_a_bom_and_a_semicolon_header(): void
    {
        $manager = $this->manager();

        Event::factory()->create(['nama_event' => 'Seminar Teknologi', 'tanggal_event' => '2026-10-27']);

        $response = $this->actingAs($manager)->get(route('reports.export.csv', ['report' => 'event']));

        $response->assertOk();

        $content = $response->streamedContent();

        $this->assertSame(
            "\xEF\xBB\xBF",
            substr($content, 0, 3),
            'The CSV does not start with a UTF-8 BOM.',
        );

        $this->assertSame(
            'ID;Nama;Tanggal;Lokasi;Status',
            $this->lines($content)[0],
            'The CSV header is not the specification\'s own column names.',
        );
    }

    public function test_the_csv_money_cells_are_bare_integers(): void
    {
        $manager = $this->manager();

        $this->workedExample($manager);

        $content = $this->export($manager, 'budgeting');

        $this->assertStringContainsString(
            '10000000;8500000;1500000',
            $content,
            'The money cells are not bare integers.',
        );

        $this->assertFalse(str_contains($content, 'Rp'), 'A money cell carries the currency mark.');
        $this->assertFalse(str_contains($content, '10.000.000'), 'A money cell carries a grouped number.');
    }

    public function test_the_csv_quotes_a_cell_that_holds_the_delimiter(): void
    {
        $manager = $this->manager();

        Vendor::factory()->create(['nama_vendor' => 'Tenda A; B "x"']);

        $content = $this->export($manager, 'vendor');

        $this->assertStringContainsString(
            '"Tenda A; B ""x"""',
            $content,
            'The cell that holds the delimiter is not enclosed and doubled.',
        );

        $rows = $this->rows($content);

        $this->assertCount(2, $rows, 'The CSV does not hold the header and one row.');
        $this->assertCount(6, $rows[1], 'The quoted cell split the row.');
        $this->assertSame('Tenda A; B "x"', $rows[1][1], 'The quoted cell did not survive the round trip.');
    }

    public function test_the_csv_percentage_is_a_bare_number_with_an_indonesian_comma(): void
    {
        $manager = $this->manager();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $whole = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($whole, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $fraction = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Sound System',
            'kategori_biaya' => 'Sound System',
            'anggaran' => 1_000_000,
        ]);

        Pengeluaran::factory()->for($fraction, 'budgetEvent')->create(['jumlah' => 853_000]);

        $content = $this->export($manager, 'budgeting');

        $this->assertStringContainsString(';85;', $content, 'The whole percentage is not a bare number.');
        $this->assertStringContainsString(';85,3;', $content, 'The fractional percentage is not an Indonesian decimal.');
        $this->assertFalse(str_contains($content, '85.3'), 'The fractional percentage carries an English decimal mark.');
        $this->assertFalse(str_contains($content, '85%'), 'The percentage cell carries the percent sign.');
    }

    public function test_the_csv_dates_are_iso(): void
    {
        $manager = $this->manager();

        Event::factory()->create(['nama_event' => 'Seminar Teknologi', 'tanggal_event' => '2026-10-27']);

        $content = $this->export($manager, 'event');

        $this->assertStringContainsString(
            ';2026-10-27;',
            $content,
            'The date cell is not an ISO day.',
        );

        $this->assertFalse(
            str_contains($content, 'Oktober'),
            'The date cell carries the screen\'s long Indonesian date.',
        );
    }

    public function test_the_export_equals_the_screen_for_the_same_filters(): void
    {
        $manager = $this->manager();

        Event::factory()->create(['nama_event' => 'Seminar Teknologi', 'status_event' => EventStatus::Selesai]);
        Event::factory()->create(['nama_event' => 'Rapat Tahunan', 'status_event' => EventStatus::Selesai]);
        Event::factory()->create(['nama_event' => 'Pameran Vendor', 'status_event' => EventStatus::Direncanakan]);

        $filters = ['report' => 'event', 'status' => EventStatus::Selesai->value];

        $screen = $this->actingAs($manager)->get(route('reports.index', $filters));

        $screen->assertOk();

        $content = $this->export($manager, 'event', ['status' => EventStatus::Selesai->value]);

        $screenRows = $this->screenRows($screen->getContent());
        $exportRows = array_slice($this->rows($content), 1);

        $this->assertCount(
            count($screenRows),
            $exportRows,
            'The export does not hold the screen\'s rows.',
        );

        $this->assertSame(
            array_map(static fn (array $row): string => (string) $row[1], $screenRows),
            array_map(static fn (array $row): string => (string) $row[1], $exportRows),
            'The export does not hold the screen\'s rows in the screen\'s order.',
        );
    }

    public function test_the_export_covers_the_whole_filtered_set_not_one_page(): void
    {
        $manager = $this->manager();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        BudgetEvent::factory()->count(30)->for($event, 'event')->create([
            'kategori_biaya' => 'Penyewaan Tenda',
        ]);

        $response = $this->actingAs($manager)->get(route('reports.export.csv', ['report' => 'budgeting']));

        $response->assertOk();

        $rows = $this->rows($response->streamedContent());

        $this->assertCount(31, $rows, 'The export does not hold the whole filtered set.');
        $this->assertCount(30, array_slice($rows, 1), 'The export holds one page of the filtered set.');

        // The navigation is not a filter, so it is not recorded as one.
        $payload = $this->lastAudit()->after_value;

        $this->assertArrayNotHasKey(
            'page',
            $payload['filter'],
            'The audit payload records the page as a filter.',
        );
    }

    public function test_the_empty_export_holds_only_the_header_and_records_zero_rows(): void
    {
        $manager = $this->manager();

        $response = $this->actingAs($manager)->get(route('reports.export.csv', ['report' => 'event']));

        $response->assertOk();

        $rows = $this->rows($response->streamedContent());

        $this->assertCount(1, $rows, 'The empty export holds more than its header.');
        $this->assertSame('ID;Nama;Tanggal;Lokasi;Status', implode(';', $rows[0]), 'The empty export lost its header.');

        $this->assertSame(
            0,
            $this->lastAudit()->after_value['baris'],
            'The audit row does not count the empty export as zero rows.',
        );
    }

    public function test_the_vendor_report_exports_two_files(): void
    {
        $manager = $this->manager();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Tenda Panggung',
        ]);

        $vendor = Vendor::factory()->create(['nama_vendor' => 'Tenda Utama', 'jenis_vendor' => 'Tenda']);

        EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $register = $this->actingAs($manager)->get(route('reports.export.csv', [
            'report' => 'vendor',
            'section' => 'vendors',
        ]));

        $register->assertOk();

        $relations = $this->actingAs($manager)->get(route('reports.export.csv', [
            'report' => 'vendor',
            'section' => 'relations',
        ]));

        $relations->assertOk();

        $this->assertSame(
            'ID;Nama;Jenis Layanan;Alamat;Kontak;Status',
            implode(';', $this->rows($register->streamedContent())[0]),
            'The register file does not carry the register\'s header.',
        );

        $this->assertSame(
            'Vendor;Jenis Layanan;Event;Kebutuhan;Status',
            implode(';', $this->rows($relations->streamedContent())[0]),
            'The relations file does not carry the relations\' header.',
        );

        $this->assertNotSame(
            $register->headers->get('content-disposition'),
            $relations->headers->get('content-disposition'),
            'The two files carry the same name.',
        );
    }

    public function test_an_unknown_section_serves_the_register(): void
    {
        $manager = $this->manager();

        Vendor::factory()->create(['nama_vendor' => 'Tenda Utama']);

        $content = $this->export($manager, 'vendor', ['section' => 'wat']);

        $this->assertSame(
            'ID;Nama;Jenis Layanan;Alamat;Kontak;Status',
            implode(';', $this->rows($content)[0]),
            'An unknown section did not serve the register.',
        );
    }

    public function test_the_budgeting_csv_reproduces_the_spec_example(): void
    {
        $manager = $this->manager();

        $this->workedExample($manager);

        $rows = $this->rows($this->export($manager, 'budgeting'));

        $this->assertCount(2, $rows, 'The example export does not hold its header and one row.');
        $this->assertSame(
            'Seminar Teknologi;Penyewaan Tenda;10000000;8500000;1500000;85;Dalam Batas',
            implode(';', $rows[1]),
            'The budgeting row is not the specification\'s worked example.',
        );
    }

    public function test_one_ekspor_row_is_written_with_its_payload(): void
    {
        $manager = $this->manager();

        $this->workedExample($manager);

        $before = AuditLog::query()->count();

        $this->actingAs($manager)
            ->get(route('reports.export.csv', ['report' => 'budgeting', 'kategori' => 'Penyewaan']))
            ->assertOk();

        $this->assertSame(
            $before + 1,
            AuditLog::query()->count(),
            'The export did not write exactly one audit row.',
        );

        $row = $this->lastAudit();

        $this->assertSame('ekspor', $row->action, 'The audit row does not carry the export action.');
        $this->assertSame($manager->id, $row->actor_id, 'The audit row does not carry the caller.');
        $this->assertSame('budget', $row->entity, 'The audit row does not carry the budget entity.');
        $this->assertNull($row->entity_id, 'The audit row names a single row.');
        $this->assertNull($row->before_value, 'The audit row carries a before value.');

        $payload = $row->after_value;

        $this->assertSame('budgeting', $payload['laporan'], 'The payload does not name the report.');
        $this->assertSame('csv', $payload['format'], 'The payload does not name the format.');
        $this->assertSame(1, $payload['baris'], 'The payload does not count the data rows.');
        $this->assertSame(
            ['kategori' => 'Penyewaan'],
            $payload['filter'],
            'The payload does not carry the applied filters.',
        );
        $this->assertArrayNotHasKey('report', $payload['filter'], 'The payload records the report as a filter.');
        $this->assertArrayNotHasKey('page', $payload['filter'], 'The payload records the page as a filter.');
    }

    public function test_the_export_is_recorded_before_the_stream_starts(): void
    {
        $manager = $this->manager();

        $this->workedExample($manager);

        $response = $this->actingAs($manager)->get(route('reports.export.csv', ['report' => 'budgeting']));

        $response->assertOk();

        // The row exists before the stream is consumed: a stream that
        // aborted early would leave no record at all.
        $row = $this->lastAudit();

        $this->assertSame('ekspor', $row->action, 'The export wrote no audit row before the stream.');

        $rows = $this->rows($response->streamedContent());

        $this->assertSame(
            count($rows) - 1,
            $row->after_value['baris'],
            'The audit row does not count the rows the file holds.',
        );
    }

    public function test_the_owner_budgeting_export_records_the_snapshot_source_and_the_cutoff(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        $this->approveBudget($budget, $owner);

        $this->actingAs($owner)->get(route('owner.reports.export.csv', [
            'report' => 'budgeting',
            'as_of' => '2026-10-20',
        ]))->assertOk();

        $payload = $this->lastAudit()->after_value;

        $this->assertSame('snapshot', $payload['sumber'], 'The payload does not name the frozen source.');
        $this->assertSame('2026-10-20', $payload['as_of'], 'The payload does not carry the cutoff.');
        $this->assertSame('budget', $this->lastAudit()->entity, 'The payload names the wrong entity.');

        $this->actingAs($owner)->get(route('owner.reports.export.csv', [
            'report' => 'budgeting',
        ]))->assertOk();

        $payload = $this->lastAudit()->after_value;

        $this->assertSame('snapshot', $payload['sumber'], 'The payload does not name the frozen source.');
        $this->assertNull($payload['as_of'], 'The payload carries a cutoff that was not set.');
    }

    public function test_the_owner_event_export_records_a_live_source(): void
    {
        $owner = $this->owner();

        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $this->actingAs($owner)->get(route('owner.reports.export.csv', [
            'report' => 'event',
        ]))->assertOk();

        $payload = $this->lastAudit()->after_value;

        $this->assertSame('live', $payload['sumber'], 'The payload does not name the live source.');
        $this->assertSame('event', $this->lastAudit()->entity, 'The payload names the wrong entity.');
    }

    public function test_the_owner_budgeting_csv_carries_the_signed_variance(): void
    {
        $owner = $this->owner();

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $later = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'A Later',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($later, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $this->approveBudget($later, $owner);

        Pengeluaran::factory()->for($later, 'budgetEvent')->create(['jumlah' => 500_000]);

        $unchanged = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'B Unchanged',
            'kategori_biaya' => 'Sound System',
            'anggaran' => 5_000_000,
        ]);

        Pengeluaran::factory()->for($unchanged, 'budgetEvent')->create(['jumlah' => 1_000_000]);

        $this->approveBudget($unchanged, $owner);

        $deactivated = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'C Deactivated',
            'kategori_biaya' => 'Dekorasi',
            'anggaran' => 3_000_000,
        ]);

        $this->approveBudget($deactivated, $owner);

        $deactivated->delete();

        $content = $this->export($owner, 'budgeting', [], 'owner');

        $rows = $this->rows($content);

        $this->assertCount(4, $rows, 'The export does not hold the header and three rows.');

        $this->assertSame('-500000', $rows[1][7], 'The variance does not carry its sign.');
        $this->assertSame('0', $rows[2][7], 'An unchanged line does not carry a zero variance.');
        $this->assertSame('', $rows[3][7], 'A deactivated line does not carry an empty variance.');
    }

    public function test_a_role_without_the_module_is_refused_on_both_operational_export_routes(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                // The toggle opens the surface; only the event module is read,
                // so the budgeting export is refused by the module gate, not
                // the entry gate.
                'laporan' => ['read' => true],
                'event' => ['read' => true, 'write' => false],
            ],
        ]);

        $before = AuditLog::query()->count();

        $this->actingAs($staff)
            ->get(route('reports.print', ['report' => 'budgeting']))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('reports.export.csv', ['report' => 'budgeting']))
            ->assertForbidden();

        $this->assertSame(
            $before,
            AuditLog::query()->count(),
            'A refused export wrote an audit row.',
        );
    }

    public function test_every_role_but_the_owner_is_refused_on_both_owner_export_routes(): void
    {
        $before = AuditLog::query()->count();

        foreach ([Role::Manager, Role::Staff, Role::WebManager, Role::Client] as $role) {
            $account = User::factory()->create(['peran' => $role]);

            $this->actingAs($account)
                ->get(route('owner.reports.print', ['report' => 'event']))
                ->assertForbidden();

            $this->actingAs($account)
                ->get(route('owner.reports.export.csv', ['report' => 'event']))
                ->assertForbidden();
        }

        $this->assertSame(
            $before,
            AuditLog::query()->count(),
            'A refused export wrote an audit row.',
        );
    }

    public function test_the_screens_carry_the_export_controls(): void
    {
        $manager = $this->manager();

        $content = $this->actingAs($manager)
            ->get(route('reports.index', ['report' => 'event', 'status' => 'Selesai']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Cetak', $content, 'The screen offers no print control.');
        $this->assertStringContainsString('CSV', $content, 'The screen offers no CSV control.');
        $this->assertFalse(str_contains($content, 'PDF'), 'The screen offers a PDF control the matrix does not grant.');

        // Every link carries the current filters.
        $this->assertStringContainsString(
            route('reports.print', ['report' => 'event']),
            $content,
            'The print control does not point at the print route.',
        );
        $this->assertStringContainsString(
            route('reports.export.csv', ['report' => 'event']),
            $content,
            'The CSV control does not point at the export route.',
        );
        $this->assertStringContainsString('status=Selesai', $content, 'The export controls lose the current filter.');

        // The vendor report carries two CSV links: one file per table.
        $vendor = $this->actingAs($manager)
            ->get(route('reports.index', ['report' => 'vendor']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('section=vendors', $vendor, 'The vendor screen has no register link.');
        $this->assertStringContainsString('section=relations', $vendor, 'The vendor screen has no relations link.');

        // The Owner's screen carries all three, the PDF included.
        $owner = $this->owner();

        $ownerContent = $this->actingAs($owner)
            ->get(route('owner.reports.index', ['report' => 'event']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Cetak', $ownerContent, 'The Owner\'s screen offers no print control.');
        $this->assertStringContainsString('CSV', $ownerContent, 'The Owner\'s screen offers no CSV control.');
        $this->assertStringContainsString('PDF', $ownerContent, 'The Owner\'s screen offers no PDF control.');
        $this->assertStringContainsString('format=pdf', $ownerContent, 'The PDF control does not point at the PDF heading.');
    }

    public function test_the_print_view_carries_the_export_controls_in_its_chrome(): void
    {
        $manager = $this->manager();

        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $content = $this->actingAs($manager)
            ->get(route('reports.print', ['report' => 'event']))
            ->assertOk()
            ->getContent();

        $chrome = $this->chrome($content);

        $this->assertStringContainsString('Cetak', $chrome, 'The print chrome offers no print control.');
        $this->assertStringContainsString('CSV', $chrome, 'The print chrome offers no CSV control.');
        $this->assertFalse(str_contains($chrome, 'PDF'), 'The print chrome offers a PDF control the matrix does not grant.');

        $this->assertStringContainsString(
            route('reports.export.csv', ['report' => 'event']),
            $chrome,
            'The print chrome does not point at the export route.',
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
     * The specification's worked example: a budget of ten million, spent
     * eight and a half million.
     */
    private function workedExample(User $manager): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);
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
     * The exported file, read through the stream.
     *
     * @param  array<string, mixed>  $parameters
     */
    private function export(User $account, string $report, array $parameters = [], string $family = 'operational'): string
    {
        $route = $family === 'owner' ? 'owner.reports.export.csv' : 'reports.export.csv';

        $response = $this->actingAs($account)->get(route($route, ['report' => $report] + $parameters));

        $response->assertOk();

        return $response->streamedContent();
    }

    /**
     * The last audit row, the one the export wrote.
     */
    private function lastAudit(): AuditLog
    {
        $rows = AuditLog::query()->orderByDesc('id')->limit(1)->get();

        $this->assertCount(1, $rows, 'The export wrote no audit row.');

        return $rows->first();
    }

    /**
     * The CSV's lines, the BOM stripped from the first.
     *
     * @return list<string>
     */
    private function lines(string $content): array
    {
        $content = (string) preg_replace('/^\xEF\xBB\xBF/', '', $content);

        return array_values(array_filter(
            explode("\n", $content),
            static fn (string $line): bool => $line !== '',
        ));
    }

    /**
     * The CSV's rows, parsed back into their cells.
     *
     * @return list<list<string>>
     */
    private function rows(string $content): array
    {
        return array_map(
            static fn (string $line): array => str_getcsv($line, ';', '"', ''),
            $this->lines($content),
        );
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
     * The rendered body rows of every table, one array of cells per row.
     *
     * @return list<list<string>>
     */
    private function screenRows(string $content): array
    {
        preg_match_all('/<tbody>(.*?)<\/tbody>/s', $this->html($content), $tables);

        $rows = [];

        foreach ($tables[1] ?? [] as $table) {
            preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $table, $matches);

            foreach ($matches[1] ?? [] as $row) {
                preg_match_all('/<td[^>]*>(.*?)<\/td>/s', $row, $cells);

                $rows[] = array_map(
                    static fn (string $cell): string => trim((string) preg_replace('/\s+/', ' ', strip_tags($cell))),
                    $cells[1] ?? [],
                );
            }
        }

        return $rows;
    }

    /**
     * The print view's chrome — the block that is hidden in the print.
     */
    private function chrome(string $content): string
    {
        preg_match('/<div class="chrome no-print">(.*?)<\/div>/s', $this->html($content), $matches);

        return $matches[1] ?? '';
    }
}
