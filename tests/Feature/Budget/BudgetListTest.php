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
 * The budget register (concept/07-budgeting.md:26-36,
 * concept/pages/budgeting.md:15-18).
 *
 * The register reads the budget lines for an account that may read the
 * budgeting module, narrows them by the search and the event filter, and
 * refuses every other account server-side. It writes nothing and audits
 * nothing: the rows' own figures are derived, never stored.
 */
class BudgetListTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_register_shows_the_budget_rows(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        $response = $this->actingAs($this->manager())->get(route('budgets.index'));

        $response->assertOk();

        $rows = $this->rows($response->getContent());

        $this->assertCount(1, $rows, 'The register does not hold exactly the one recorded line.');

        // The eight columns, in order: the event, the line's own name, the
        // category, the three money figures and the two statuses, then the
        // actions. The realisation and the remaining are derived from the
        // line's expenses, never stored.
        $this->assertSame(
            [
                'Seminar Teknologi',
                'Penyewaan Tenda',
                'Penyewaan',
                'Rp10.000.000',
                'Rp8.500.000',
                'Rp1.500.000',
                'DisetujuiDalam Batas',
                'LihatUbahHapus',
            ],
            $this->cells($rows[0]),
        );

        // The locked direction (concept/11-ui-visual-direction.md:272) sets
        // figures right-aligned and tabular.
        $row = $rows[0];

        foreach (['Rp10.000.000', 'Rp8.500.000', 'Rp1.500.000'] as $figure) {
            $this->assertMatchesRegularExpression(
                '/<td class="[^"]*text-right[^"]*tabular-nums">\s*'.preg_quote($figure, '/').'\s*<\/td>/',
                $row,
                "The {$figure} cell is not right-aligned and tabular.",
            );
        }

        // The view action points at the event's Anggaran tab, which is a
        // route this phase does not own but Phase 2 already serves.
        $this->assertStringContainsString(
            'href="'.route('events.show', ['event' => $event->id, 'tab' => 'anggaran']).'"',
            $row,
            'The view action does not point at the event\'s budget tab.',
        );
    }

    public function test_the_register_shows_the_header_summary(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $first = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->for($first, 'budgetEvent')->create(['jumlah' => 8_500_000]);

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Konsumsi',
            'anggaran' => 2_000_000,
        ]);

        $response = $this->actingAs($this->manager())->get(route('budgets.index'));

        $response->assertOk();

        // The summary is isolated from the table below it: the realisation
        // figure appears in both, so a page-wide assertion would prove
        // nothing about the header.
        $summary = $this->summary($response->getContent());

        $this->assertStringContainsString('Rp12.000.000', $summary, 'The summary does not show the total budget.');
        $this->assertStringContainsString('Rp8.500.000', $summary, 'The summary does not show the total realisation.');
        $this->assertStringContainsString('Rp3.500.000', $summary, 'The summary does not show the remaining amount.');
        $this->assertStringContainsString('70,8%', $summary, 'The summary does not show the percentage.');

        // The summary covers the whole filtered set, not the page: a summary
        // that changed between page 1 and page 2 would be worse than none.
        BudgetEvent::factory()->count(28)->for($event, 'event')->create(['anggaran' => 1_000_000]);

        $paged = $this->actingAs($this->manager())->get(route('budgets.index'));

        $paged->assertOk();

        $this->assertCount(25, $this->rows($paged->getContent()), 'The first page does not hold 25 rows.');

        $this->assertStringContainsString(
            'Rp40.000.000',
            $this->summary($paged->getContent()),
            'The summary counts the page and not the whole filtered set.',
        );
    }

    public function test_the_search_narrows_the_register(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        $other = Event::factory()->create(['nama_event' => 'Pameran Produk']);

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Sewa',
        ]);

        BudgetEvent::factory()->for($other, 'event')->create([
            'nama_anggaran' => 'Konsumsi',
            'kategori_biaya' => 'Makan',
        ]);

        $manager = $this->manager();

        // The event's name.
        $byEvent = $this->actingAs($manager)->get(route('budgets.index', ['q' => 'Seminar']));

        $byEvent->assertOk();

        $this->assertCount(1, $this->rows($byEvent->getContent()), 'The search on the event name did not narrow the register.');

        $this->assertStringContainsString('Penyewaan Tenda', $this->table($byEvent->getContent()), 'The search lost the matching line.');
        $this->assertFalse(str_contains($this->table($byEvent->getContent()), 'Konsumsi'), 'The search on the event name kept the other line.');

        // The line's own name.
        $byName = $this->actingAs($manager)->get(route('budgets.index', ['q' => 'Penyewaan']));

        $byName->assertOk();

        $this->assertCount(1, $this->rows($byName->getContent()), 'The search on the budget name did not narrow the register.');
        $this->assertStringContainsString('Penyewaan Tenda', $this->table($byName->getContent()), 'The search lost the matching line.');
        $this->assertFalse(str_contains($this->table($byName->getContent()), 'Konsumsi'), 'The search on the budget name kept the other line.');

        // The category.
        $byCategory = $this->actingAs($manager)->get(route('budgets.index', ['q' => 'Makan']));

        $byCategory->assertOk();

        $this->assertCount(1, $this->rows($byCategory->getContent()), 'The search on the category did not narrow the register.');
        $this->assertStringContainsString('Konsumsi', $this->table($byCategory->getContent()), 'The search lost the matching line.');
        $this->assertFalse(str_contains($this->table($byCategory->getContent()), 'Penyewaan Tenda'), 'The search on the category kept the other line.');

        // A crafted query string may carry an array (`?q[]=…`). The value is
        // not a search term, so the register shows every line: the screen
        // renders, it never fails.
        $crafted = $this->actingAs($manager)->get(route('budgets.index', ['q' => ['x']]));

        $crafted->assertOk();

        $this->assertCount(2, $this->rows($crafted->getContent()), 'A crafted search term narrowed the register.');
    }

    public function test_the_event_filter_narrows_the_register(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        $other = Event::factory()->create(['nama_event' => 'Pameran Produk']);

        // The category is pinned, not random: the factory's default draws
        // kategori_biaya from a list that includes 'Konsumsi', and a random
        // pick would make the row contain the very string the next assertion
        // proves must be gone.
        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Dekorasi',
        ]);
        BudgetEvent::factory()->for($other, 'event')->create(['nama_anggaran' => 'Konsumsi']);

        $manager = $this->manager();

        $response = $this->actingAs($manager)->get(route('budgets.index', ['event' => $event->id]));

        $response->assertOk();

        $this->assertCount(1, $this->rows($response->getContent()), 'The event filter did not narrow the register.');

        $this->assertStringContainsString('Penyewaan Tenda', $this->table($response->getContent()), 'The event filter lost the matching line.');
        $this->assertFalse(str_contains($this->table($response->getContent()), 'Konsumsi'), 'The event filter kept the other event\'s line.');

        // A non-numeric filter value is not an event: it is ignored, not
        // fatal.
        $ignored = $this->actingAs($manager)->get(route('budgets.index', ['event' => 'wat']));

        $ignored->assertOk();

        $this->assertCount(2, $this->rows($ignored->getContent()), 'A non-numeric event filter narrowed the register.');
    }

    public function test_the_register_says_so_when_it_is_empty(): void
    {
        $response = $this->actingAs($this->manager())->get(route('budgets.index'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Belum ada anggaran.', $html, 'The Indonesian empty state is missing.');
        $this->assertFalse(str_contains($html, '<table'), 'The empty register still renders a table.');

        // The empty state offers the action that fills it, now that the
        // create route exists. The assertion is made on the block that
        // follows the empty-state marker, so the header's own button cannot
        // satisfy it.
        $emptyState = substr($html, (int) strpos($html, 'Belum ada anggaran.'));

        $this->assertStringContainsString(
            'href="'.route('budgets.create').'"',
            $emptyState,
            'The empty state offers no working create action.',
        );
    }

    public function test_the_filtered_empty_state_says_so(): void
    {
        BudgetEvent::factory()->create(['nama_anggaran' => 'Penyewaan Tenda']);

        $response = $this->actingAs($this->manager())->get(route('budgets.index', ['q' => 'Tenda Roder']));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Tidak ada anggaran yang cocok.', $html, 'The filtered empty state is missing.');
        $this->assertFalse(str_contains($html, '<table'), 'The filtered empty register still renders a table.');

        // The empty-register copy is not rendered as well: the two states
        // say different things and only one of them is true here.
        $this->assertFalse(str_contains($html, 'Belum ada anggaran.'), 'The empty-register copy is rendered in the filtered state.');

        // The filtered empty state offers the way back to the full register.
        $emptyState = substr($html, (int) strpos($html, 'Tidak ada anggaran yang cocok.'));

        $this->assertStringContainsString(
            'href="'.route('budgets.index').'"',
            $emptyState,
            'The filtered empty state offers no Reset link.',
        );
    }

    public function test_the_register_paginates_at_25(): void
    {
        BudgetEvent::factory()->count(30)->create(['nama_anggaran' => 'Anggaran Seminar']);

        $manager = $this->manager();

        $first = $this->actingAs($manager)->get(route('budgets.index', ['q' => 'Seminar']));

        $first->assertOk();

        $this->assertCount(25, $this->rows($first->getContent()), 'The first page does not hold 25 rows.');

        // The search survives the page change: a visitor who narrowed the
        // register must not land on page 2 of the whole one.
        preg_match('/href="([^"]*page=2[^"]*)"/', $this->html($first->getContent()), $matches);

        $this->assertArrayHasKey(1, $matches, 'The paginator offers no second page.');

        parse_str((string) parse_url(html_entity_decode($matches[1]), PHP_URL_QUERY), $query);

        $this->assertSame('Seminar', $query['q'] ?? null, 'The second page link lost the search term.');

        $second = $this->actingAs($manager)->get(route('budgets.index', ['q' => 'Seminar', 'page' => 2]));

        $second->assertOk();

        $this->assertCount(5, $this->rows($second->getContent()), 'The second page does not hold the remaining five lines.');
    }

    public function test_the_owner_reads_the_register_without_write_actions(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        BudgetEvent::factory()->for($event, 'event')->create(['nama_anggaran' => 'Penyewaan Tenda']);

        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->get(route('budgets.index'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Penyewaan Tenda', $this->table($response->getContent()), 'The Owner cannot read the register.');

        // The action column belongs to every reader: Lihat is a read action.
        // Ubah, Hapus and the add action are write-gated, and a hidden
        // control is never the authority — the server refuses them too.
        $row = $this->rowFor($html, 'Penyewaan Tenda');

        $this->assertTrue($row !== '', 'The Owner\'s budget row was not found.');
        $this->assertTrue(str_contains($row, 'Lihat'), 'The Owner\'s row offers no view action.');
        $this->assertFalse(str_contains($row, 'Ubah'), 'The Owner\'s row offers the edit action.');
        $this->assertFalse(str_contains($row, 'Hapus'), 'The Owner\'s row offers the delete action.');
        $this->assertFalse(str_contains($html, 'Tambah Anggaran'), 'The Owner sees the add-budget action.');
    }

    public function test_a_staff_member_without_budget_read_access_is_refused(): void
    {
        BudgetEvent::factory()->create(['nama_anggaran' => 'Penyewaan Tenda']);

        // The account holds another module's grant, so the refusal is about
        // the budgeting module and not about Staff accounts in general.
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        $this->actingAs($staff)
            ->get(route('budgets.index'))
            ->assertForbidden();
    }

    public function test_a_client_is_refused(): void
    {
        BudgetEvent::factory()->create(['nama_anggaran' => 'Penyewaan Tenda']);

        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)
            ->get(route('budgets.index'))
            ->assertForbidden();
    }

    public function test_the_register_renders_an_overspent_line_instead_of_failing(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $budget = BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        // Spend more than the line budgets: the remaining is negative, and
        // the register must render it (Rp-2.000.000) rather than throw.
        Pengeluaran::factory()->for($budget, 'budgetEvent')->create(['jumlah' => 12_000_000]);

        $response = $this->actingAs($this->manager())->get(route('budgets.index'));

        $response->assertOk();

        $row = $this->rowFor($this->html($response->getContent()), 'Penyewaan Tenda');

        $this->assertTrue($row !== '', 'The overspent line is not rendered.');
        $this->assertStringContainsString('Rp-2.000.000', $row, 'The overspent line does not render its negative remaining.');
    }

    public function test_the_register_renders_both_status_chips_and_the_rejected_line_stays_visible(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Konsumsi Ditolak',
            'kategori_biaya' => 'Konsumsi',
            'anggaran' => 5_000_000,
            'status_budget' => BudgetEventStatus::Ditolak,
            'catatan_penolakan' => 'Anggaran tidak sesuai dengan kebutuhan event.',
        ]);

        BudgetEvent::factory()->for($event, 'event')->create([
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        $response = $this->actingAs($this->manager())->get(route('budgets.index'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The refused line is visible: nothing is hidden from the register.
        $row = $this->rowFor($html, 'Konsumsi Ditolak');

        $this->assertTrue($row !== '', 'The rejected line is not rendered.');
        $this->assertTrue(str_contains($row, 'Ditolak'), 'The rejected line carries no approval chip.');
        $this->assertTrue(str_contains($row, 'Dalam Batas'), 'The rejected line carries no limit chip.');
        $this->assertTrue(str_contains($row, 'Rp5.000.000'), 'The rejected line does not show its amount.');

        // But its money is outside the plan: the summary counts the approved
        // line alone.
        $summary = $this->summary($response->getContent());

        $this->assertStringContainsString('Rp10.000.000', $summary, 'The summary does not show the approved line\'s budget.');
        $this->assertFalse(str_contains($summary, 'Rp5.000.000'), 'The refused money is counted in the summary.');

        // And the summary says so, in the active language.
        $this->assertStringContainsString(
            'Anggaran yang ditolak tidak dihitung dalam total.',
            $summary,
            'The summary does not state that the rejected budgets are excluded.',
        );
    }

    /**
     * A Manager — the role that holds every operational module and so the
     * baseline actor for the register's own behaviour.
     */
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
     * The register's header summary, isolated from the table below it.
     *
     * The realisation figure appears in the summary and in the row of the
     * line that carries it, so a page-wide assertion would be satisfied by
     * the table and would prove nothing about the header.
     */
    private function summary(string $content): string
    {
        preg_match('/<section[^>]*>(.*?)<\/section>/s', $this->html($content), $matches);

        return $matches[1] ?? '';
    }

    /**
     * The rendered table body, or an empty string when the page shows no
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
     * The rendered table row of one budget line, or an empty string when no
     * row carries the needle.
     *
     * The row is isolated so an assertion is about that line's row and not
     * about the whole page, where another element could satisfy it.
     */
    private function rowFor(string $content, string $needle): string
    {
        foreach (explode('<tr', $content) as $row) {
            if (str_contains($row, $needle)) {
                return $row;
            }
        }

        return '';
    }

    /**
     * The text of one row's cells, in column order.
     *
     * @return list<string>
     */
    private function cells(string $row): array
    {
        preg_match_all('/<td[^>]*>(.*?)<\/td>/s', $row, $matches);

        // Row actions carry a visually hidden row name for screen readers; it
        // is not visible content, so it is stripped before comparing cells.
        return array_map(
            static fn (string $cell): string => trim((string) preg_replace(
                '/\s+/',
                ' ',
                strip_tags((string) preg_replace('/<span class="sr-only">.*?<\/span>/s', '', $cell)),
            )),
            $matches[1] ?? [],
        );
    }
}
