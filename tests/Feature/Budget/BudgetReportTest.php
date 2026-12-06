<?php

namespace Tests\Feature\Budget;

use App\Enums\BudgetEventStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The budget report (Report.md:1983/row 10).
 *
 * The report reproduces what the budget lines carry: the event, the line's
 * figures and the status chips (concept/08-reports-audit.md:58-64,
 * concept/pages/reports.md:38-44). The figures are the report's own trailer
 * over the whole filtered set and the line's own row — identical, because
 * they read the same source, `App\Budget\BudgetSummary`.
 */
class BudgetReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_budget_report_shows_the_numbers(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $rows = $this->rows($this->rowsBlock($html));

        $this->assertCount(1, $rows, 'The report does not hold exactly the one recorded line.');

        $cells = $this->cells($rows[0]);

        $this->assertSame('Seminar Teknologi', $cells[0], 'The report does not name the event.');
        $this->assertSame('Rp10.000.000', $cells[2], 'The report did not record the budgeted amount.');
        $this->assertSame('Rp8.500.000', $cells[3], 'The report did not record the spent amount.');
        $this->assertSame('Rp1.500.000', $cells[4], 'The report did not record the remaining amount.');
        $this->assertSame('85%', $cells[5], 'The report did not record the percentage.');
        $this->assertSame('Disetujui Dalam Batas', $cells[6], 'The report did not record the line status.');

        $trailer = $this->trailer($html);

        $this->assertStringContainsString('Rp10.000.000', $trailer, 'The trailer lost the total budget.');
        $this->assertStringContainsString('Rp8.500.000', $trailer, 'The trailer lost the total realisation.');
        $this->assertStringContainsString('Rp1.500.000', $trailer, 'The trailer lost the remaining amount.');
        $this->assertStringContainsString('85%', $trailer, 'The trailer lost the percentage.');
        $this->assertStringContainsString('Dalam Batas', $trailer, 'The trailer lost the limit status.');
    }

    public function test_the_budget_report_shows_both_languages(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The title leads with the Indonesian heading; the trailer's section
        // label still carries both languages in one line.
        $response->assertSee('Laporan Anggaran');

        // The trailer's section label carries both languages in one line.
        $this->assertStringContainsString(
            'Total anggaran / Total budget',
            $html,
            'The trailer lost its bilingual label.',
        );
    }

    public function test_the_budget_report_is_closed_without_the_module(): void
    {
        // A Staff account with the Laporan toggle (the surface's entry gate)
        // but WITHOUT the budgeting module read: the 403 must come from the
        // module gate, not the entry gate.
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                'laporan' => ['read' => true],
                Module::Event->value => ['read' => true, 'write' => true],
            ],
        ]);

        $this->actingAs($staff)->get(route('reports.index', ['report' => 'budgeting']))->assertForbidden();
    }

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
     * The ledger trailer: the totals of the whole filtered set.
     */
    private function trailer(string $content): string
    {
        return $this->section($content, 'Total anggaran / Total budget');
    }

    /**
     * The block that holds the budget lines.
     */
    private function rowsBlock(string $content): string
    {
        return $this->section($content, 'Daftar anggaran / Budget rows');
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
     * The rendered body rows, one string per budget line.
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

        return array_map(
            static fn (string $cell): string => trim((string) preg_replace('/\s+/', ' ', strip_tags($cell))),
            $matches[1] ?? [],
        );
    }
}
