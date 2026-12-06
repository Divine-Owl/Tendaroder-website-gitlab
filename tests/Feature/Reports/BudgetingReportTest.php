<?php

namespace Tests\Feature\Reports;

use App\Enums\BudgetEventStatus;
use App\Enums\Role;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The budgeting report's screen (concept/08-reports-audit.md:58-64,
 * concept/pages/reports.md:38-44).
 *
 * The screen shows the live budget lines with their figures, a ledger
 * trailer over the whole filtered set, and the specification's own worked
 * example. It writes nothing and audits nothing.
 */
class BudgetingReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_report_reproduces_the_spec_example_on_the_screen(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        // The specification's worked example (concept/07-budgeting.md:96-113).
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

        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        $trailer = $this->trailer($response->getContent());

        $this->assertStringContainsString('Rp10.000.000', $trailer, 'The trailer does not show the total budget.');
        $this->assertStringContainsString('Rp8.500.000', $trailer, 'The trailer does not show the total realisation.');
        $this->assertStringContainsString('Rp1.500.000', $trailer, 'The trailer does not show the remaining amount.');
        $this->assertStringContainsString('85%', $trailer, 'The trailer does not show the specification\'s percentage.');
        $this->assertStringContainsString('Dalam Batas', $trailer, 'The trailer does not show the specification\'s limit status.');
    }

    public function test_the_trailer_sits_above_the_table_with_a_double_rule(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        $content = $response->getContent();

        // The total block reads like a ledger head, above the rows.
        $this->assertLessThan(
            strpos($content, 'Daftar anggaran / Budget rows'),
            strpos($content, 'Total anggaran / Total budget'),
            'The trailer does not sit above the table.',
        );

        // The double rule above the total row.
        $this->assertStringContainsString(
            'border-double',
            $this->trailer($content),
            'The trailer does not carry the double rule above the total.',
        );
    }

    public function test_a_line_over_budget_shows_melebihi(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 1_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 1_500_000]);

        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        $rows = $this->rows($this->rowsBlock($response->getContent()));

        $this->assertCount(1, $rows, 'The report does not hold the line.');

        // Two chips: the approval and the limit. Each carries its text, so
        // colour is never the only signal.
        $this->assertStringContainsString('Disetujui', $rows[0], 'The line does not carry its approval chip.');
        $this->assertStringContainsString('Melebihi', $rows[0], 'The line over its budget does not show Melebihi.');

        // The remaining amount shows its minus sign: the overspend is never
        // hidden.
        $this->assertStringContainsString('-Rp500.000', $rows[0], 'The remaining amount does not show the overspend.');
    }

    public function test_a_rejected_line_renders_with_its_chip_and_a_note(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $approved = BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        Pengeluaran::factory()->for($approved, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $rejected = BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Dekorasi',
            'anggaran' => 5_000_000,
            'status_budget' => BudgetEventStatus::Ditolak,
        ]);

        Pengeluaran::factory()->for($rejected, 'budgetEvent')->create(['jumlah' => 4_000_000]);

        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        $content = $response->getContent();

        $rows = $this->rows($this->rowsBlock($content));

        $this->assertCount(2, $rows, 'The refused line is not rendered.');

        $refused = $rows[0];

        $this->assertStringContainsString('Ditolak', $refused, 'The refused line does not carry its chip.');

        // The note, in the active language.
        $this->assertStringContainsString(
            'Anggaran yang ditolak tidak dihitung dalam total.',
            $content,
            'The screen does not say that the refused line is outside the totals.',
        );

        // The totals exclude it.
        $trailer = $this->trailer($content);

        $this->assertStringContainsString('Rp10.000.000', $trailer, 'The refused line is inside the total budget.');
        $this->assertStringContainsString('Rp8.500.000', $trailer, 'The refused line is inside the total realisation.');
        $this->assertFalse(str_contains($trailer, 'Rp15.000.000'), 'The refused line is inside the total budget.');
        $this->assertFalse(str_contains($trailer, 'Rp12.500.000'), 'The refused line is inside the total realisation.');
    }

    public function test_the_report_filters_by_event_and_category(): void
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

        $byEvent = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'budgeting',
            'event' => $event->id,
        ]));

        $byEvent->assertOk();

        $this->assertCount(2, $this->rows($this->rowsBlock($byEvent->getContent())), 'The event filter did not narrow the report.');
        $this->assertStringContainsString('Rp3.000.000', $this->trailer($byEvent->getContent()), 'The trailer did not move with the event filter.');

        $byCategory = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'budgeting',
            'kategori' => 'Penyewaan',
        ]));

        $byCategory->assertOk();

        $this->assertCount(2, $this->rows($this->rowsBlock($byCategory->getContent())), 'The category filter did not narrow the report.');
        $this->assertStringContainsString('Rp7.000.000', $this->trailer($byCategory->getContent()), 'The trailer did not move with the category filter.');
    }

    public function test_the_percentage_renders_with_an_indonesian_comma_when_fractional(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'kategori_biaya' => 'Penyewaan Tenda',
            'anggaran' => 1_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 853_000]);

        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        // A fractional value keeps one decimal, with the Indonesian comma.
        $this->assertStringContainsString(
            '85,3%',
            $this->rowsBlock($response->getContent()),
            'The percentage does not render with the Indonesian comma.',
        );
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
}
