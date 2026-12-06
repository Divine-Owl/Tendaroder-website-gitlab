<?php

namespace Tests\Feature\Budget;

use App\Enums\BudgetEventStatus;
use App\Enums\Role;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The remaining budget calculation (Report.md:1983/row 9).
 *
 * The specification's own worked example — Rp10.000.000 budgeted,
 * Rp8.500.000 spent, Rp1.500.000 remaining, 85% — lives in the report's
 * trailer and in every line's row: the figures are derived from the
 * expenses' `jumlah` by `App\Budget\BudgetSummary`, never stored. The report
 * is the screen here, because it only renders a negative remaining thanks to
 * `App\Http\Controllers\Reports\Data\Rupiah` (the minus sits in front of `Rp`
 * while the budget list's `App\Support\Rupiah` refuses to render one at all).
 */
class BudgetCalculationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_remaining_budget_is_calculated_correctly(): void
    {
        $this->benchMarkFigure(
            10_000_000,
            [[5_000_000, '2026-11-01'], [3_500_000, '2026-11-08']],
            ['Rp10.000.000', 'Rp8.500.000', 'Rp1.500.000', '85%', 'Disetujui Dalam Batas'],
        );
    }

    public function test_a_zero_expense_does_not_touch_the_remaining(): void
    {
        $this->benchMarkFigure(
            10_000_000,
            [[0, '2026-11-01']],
            ['Rp10.000.000', 'Rp0', 'Rp10.000.000', '0%', 'Disetujui Dalam Batas'],
        );
    }

    public function test_an_over_budget_situation_shows_the_correct_negative_remaining(): void
    {
        $this->benchMarkFigure(
            10_000_000,
            [[8_500_000, '2026-11-01'], [3_500_000, '2026-11-08']],
            ['Rp10.000.000', 'Rp12.000.000', '-Rp2.000.000', '120%', 'Disetujui Melebihi'],
        );
    }

    /**
     * One budget line, one event, zero or more expenses, the report's line.
     *
     * @param  list<array{0: int, 1: string}>  $expenses
     * @param  list<string>  $expected  The line's cells: anggaran, realisasi, sisa, persentase, status.
     */
    private function benchMarkFigure(int $anggaran, array $expenses, array $expected): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => $anggaran,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        foreach ($expenses as [$amount, $date]) {
            Pengeluaran::factory()->create([
                'budget_event_id' => $budget->id,
                'tanggal_pengeluaran' => $date,
                'jumlah' => $amount,
                'keterangan' => 'Pembayaran '.$event->nama_event.'.',
            ]);
        }

        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'budgeting']));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $trailer = $this->trailer($html);

        $this->assertTrue($trailer !== '', 'The report has no trailer.');
        $this->assertStringContainsString('Rp10.000.000', $trailer, 'The trailer lost the total budget.');

        $rows = $this->rows($this->rowsBlock($html));

        $this->assertCount(1, $rows, 'The report does not hold exactly the one recorded line.');

        $cells = $this->cells($rows[0]);

        $this->assertSame('Seminar Teknologi', $cells[0], 'The row does not name the event.');
        $this->assertSame('Penyewaan', $cells[1], 'The row does not name the cost category.');
        $this->assertSame($expected[0], $cells[2], 'The row lost the budgeted amount.');
        $this->assertSame($expected[1], $cells[3], 'The row lost the spent amount.');
        $this->assertSame($expected[2], $cells[4], 'The row lost the remaining amount.');
        $this->assertSame($expected[3], $cells[5], 'The row lost the percentage.');
        $this->assertSame($expected[4], $cells[6], 'The row lost both status chips.');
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
