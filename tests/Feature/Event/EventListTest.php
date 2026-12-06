<?php

namespace Tests\Feature\Event;

use App\Enums\EventStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The event list (concept/05-event-management.md:25-35,
 * concept/pages/event-management.md:7-12).
 *
 * The register reads the whole event table for an account that may read the
 * event module, narrows it by the search and the status filter, and refuses
 * every other account server-side. The list writes nothing and audits nothing.
 */
class EventListTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_event_list_shows_the_events(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'status_event' => EventStatus::DalamPersiapan,
        ]);

        $response = $this->actingAs($manager)->get(route('events.index'));

        $response->assertOk();

        $rows = $this->rows($response->getContent());

        // One event was recorded, so the register holds exactly one row: an
        // extra row would be an event that does not exist.
        $this->assertCount(1, $rows, 'The list does not hold exactly the one recorded event.');

        // The five data columns, in order: ID, name, the Indonesian long date,
        // the location and the status label. The action column belongs to every
        // reader — Lihat is a read action — so a Manager's row is those five
        // cells plus Lihat, Edit and Hapus.
        $this->assertSame(
            [(string) $event->id, 'Seminar Teknologi', '12 November 2026', 'Bandung', 'Dalam Persiapan', 'LihatEditHapus'],
            $this->cells($rows[0]),
        );

        // The locked direction (concept/11-ui-visual-direction.md:283) sets
        // figures right-aligned and tabular, and the ID column already does
        // it: the date column follows the same treatment, header included.
        $html = $this->html($response->getContent());

        preg_match('/<th scope="col" class="([^"]*)">Tanggal<\/th>/', $html, $header);

        $this->assertStringContainsString('text-right', $header[1] ?? '', 'The Tanggal header is not right-aligned.');

        $this->assertMatchesRegularExpression(
            '/<td class="[^"]*text-right[^"]*tabular-nums">12 November 2026/',
            $html,
            'The Tanggal cell is not right-aligned and tabular like the ID column.',
        );
    }

    public function test_the_event_list_can_be_searched_by_name(): void
    {
        Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'lokasi' => 'Bandung',
        ]);

        Event::factory()->create([
            'nama_event' => 'Pameran Produk',
            'lokasi' => 'Surabaya',
        ]);

        $response = $this->actingAs($this->manager())
            ->get(route('events.index', ['q' => 'Seminar']));

        $response->assertOk();

        $table = $this->table($response->getContent());

        $this->assertStringContainsString('Seminar Teknologi', $table, 'The search lost the matching event.');

        // The other event is absent from the rendered register, not merely
        // absent from the assertions: a search that does not narrow the list
        // is a filter that does nothing.
        $this->assertFalse(
            str_contains($table, 'Pameran Produk'),
            'The search did not narrow the list: the other event is still shown.',
        );
        $this->assertCount(1, $this->rows($response->getContent()), 'The search did not narrow the list to one row.');
    }

    public function test_the_event_list_can_be_searched_by_location(): void
    {
        Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'lokasi' => 'Yogyakarta',
        ]);

        Event::factory()->create([
            'nama_event' => 'Pameran Produk',
            'lokasi' => 'Surabaya',
        ]);

        $response = $this->actingAs($this->manager())
            ->get(route('events.index', ['q' => 'Yogyakarta']));

        $response->assertOk();

        $table = $this->table($response->getContent());

        $this->assertStringContainsString('Seminar Teknologi', $table, 'The location search lost the matching event.');
        $this->assertFalse(
            str_contains($table, 'Pameran Produk'),
            'The location search did not narrow the list: the other event is still shown.',
        );
    }

    public function test_the_event_list_search_ignores_case(): void
    {
        Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'lokasi' => 'Bandung',
        ]);

        Event::factory()->create([
            'nama_event' => 'Pameran Produk',
            'lokasi' => 'Surabaya',
        ]);

        // The stored name is mixed case; the visitor types it in lower case.
        $response = $this->actingAs($this->manager())
            ->get(route('events.index', ['q' => 'seminar teknologi']));

        $response->assertOk();

        $table = $this->table($response->getContent());

        $this->assertStringContainsString('Seminar Teknologi', $table, 'The search is case-sensitive.');
        $this->assertFalse(
            str_contains($table, 'Pameran Produk'),
            'The case-insensitive search did not narrow the list.',
        );
    }

    public function test_the_event_list_can_be_filtered_by_status(): void
    {
        Event::factory()->create([
            'nama_event' => 'Event Rencana',
            'status_event' => EventStatus::Direncanakan,
        ]);

        Event::factory()->create([
            'nama_event' => 'Event Selesai',
            'status_event' => EventStatus::Selesai,
        ]);

        $response = $this->actingAs($this->manager())
            ->get(route('events.index', ['status' => EventStatus::Selesai->value]));

        $response->assertOk();

        $table = $this->table($response->getContent());

        $this->assertStringContainsString('Event Selesai', $table, 'The status filter lost the matching event.');
        $this->assertFalse(
            str_contains($table, 'Event Rencana'),
            'The status filter did not narrow the list: the other status is still shown.',
        );

        // The control reflects the filter that is in force, so a page change
        // does not silently drop it.
        $html = $this->html($response->getContent());

        $this->assertStringContainsString(
            'value="Selesai" selected',
            $html,
            'The status select does not show the applied filter.',
        );
        $this->assertSame(1, substr_count($html, 'selected'), 'More than one status is rendered as selected.');
    }

    public function test_the_search_and_the_status_filter_narrow_together(): void
    {
        // The only request shape an ungrouped `or` widens: the name matches
        // the search while the status does not, so
        // `nama LIKE ? OR (lokasi LIKE ? AND status = ?)` would leak this row
        // into the filtered list.
        Event::factory()->create([
            'nama_event' => 'Rapat Anggaran',
            'lokasi' => 'Bandung',
            'status_event' => EventStatus::Direncanakan,
        ]);

        // The reverse shape: the location matches while the status differs.
        Event::factory()->create([
            'nama_event' => 'Pameran Produk',
            'lokasi' => 'Gedung Anggaran',
            'status_event' => EventStatus::Direncanakan,
        ]);

        // The one event that satisfies both halves of the filter.
        Event::factory()->create([
            'nama_event' => 'Seminar Anggaran',
            'lokasi' => 'Aula',
            'status_event' => EventStatus::Selesai,
        ]);

        $response = $this->actingAs($this->manager())->get(route('events.index', [
            'q' => 'Anggaran',
            'status' => EventStatus::Selesai->value,
        ]));

        $response->assertOk();

        $table = $this->table($response->getContent());

        $this->assertStringContainsString('Seminar Anggaran', $table, 'The combined filter lost the matching event.');
        $this->assertFalse(
            str_contains($table, 'Rapat Anggaran'),
            'The name match escaped the status filter: the grouped `or` is not grouping.',
        );
        $this->assertFalse(
            str_contains($table, 'Pameran Produk'),
            'The location match escaped the status filter: the grouped `or` is not grouping.',
        );
        $this->assertCount(1, $this->rows($response->getContent()), 'The combined filter did not narrow the list to one row.');
    }

    public function test_a_rejected_event_renders_the_rust_chip_with_its_text(): void
    {
        Event::factory()->create([
            'nama_event' => 'Event Ditolak Klien',
            'status_event' => EventStatus::Ditolak,
        ]);

        $response = $this->actingAs($this->manager())->get(route('events.index'));

        $response->assertOk();

        $rows = $this->rows($response->getContent());

        $this->assertCount(1, $rows, 'The rejected event is not rendered.');

        // Both signals on the one chip: the ruled rust colour and the status
        // word. The status select renders the same word, so the assertion is
        // made against the row, never the whole page.
        $this->assertMatchesRegularExpression(
            '/<span[^>]*text-rust[^>]*>\s*Ditolak\s*<\/span>/',
            $rows[0],
            'The rejected chip does not carry the rust colour and its status text together.',
        );
    }

    public function test_an_unknown_status_filter_is_ignored(): void
    {
        Event::factory()->create([
            'nama_event' => 'Event Rencana',
            'status_event' => EventStatus::Direncanakan,
        ]);

        Event::factory()->create([
            'nama_event' => 'Event Selesai',
            'status_event' => EventStatus::Selesai,
        ]);

        // A crafted filter value is not a status: it is dropped, not fatal.
        $response = $this->actingAs($this->manager())
            ->get(route('events.index', ['status' => 'wat']));

        $response->assertOk();

        $table = $this->table($response->getContent());

        $this->assertStringContainsString('Event Rencana', $table, 'An unknown filter hid an event.');
        $this->assertStringContainsString('Event Selesai', $table, 'An unknown filter hid an event.');

        // And the select renders with no selection.
        $this->assertFalse(
            str_contains($this->html($response->getContent()), 'selected'),
            'An unknown filter value was rendered as a selected status.',
        );
    }

    public function test_a_staff_member_with_event_read_access_can_see_the_list(): void
    {
        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        $response = $this->actingAs($staff)->get(route('events.index'));

        $response->assertOk();

        $this->assertStringContainsString(
            'Seminar Teknologi',
            $this->table($response->getContent()),
            'A Staff account with event read access cannot see the list.',
        );
    }

    public function test_a_staff_member_without_event_read_access_is_refused(): void
    {
        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        // The account holds another module's grant, so the refusal is about
        // the event module and not about Staff accounts in general.
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Vendor->value => ['read' => true, 'write' => true],
            ],
        ]);

        $this->actingAs($staff)
            ->get(route('events.index'))
            ->assertForbidden();
    }

    public function test_a_client_is_refused(): void
    {
        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)
            ->get(route('events.index'))
            ->assertForbidden();
    }

    public function test_the_owner_can_see_the_list(): void
    {
        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->get(route('events.index'));

        $response->assertOk();

        $this->assertStringContainsString(
            'Seminar Teknologi',
            $this->table($response->getContent()),
            'The Owner cannot see the list it may read.',
        );
    }

    public function test_the_list_is_paginated_at_twenty_five_rows(): void
    {
        // One date for every row, so the id tiebreak decides the order and a
        // page is the same page on every run.
        Event::factory()->count(26)->create(['tanggal_event' => '2026-11-12']);

        $manager = $this->manager();

        $first = $this->actingAs($manager)->get(route('events.index'));

        $first->assertOk();

        $this->assertCount(25, $this->rows($first->getContent()), 'The first page does not hold 25 rows.');

        // The paginator offers the second page, and that page holds the one
        // remaining event.
        $this->assertStringContainsString(
            'page=2',
            $this->html($first->getContent()),
            'The paginator does not offer a second page.',
        );

        $second = $this->actingAs($manager)->get(route('events.index', ['page' => 2]));

        $second->assertOk();

        $this->assertCount(1, $this->rows($second->getContent()), 'The second page does not hold the remaining event.');
    }

    public function test_a_page_past_the_last_page_says_the_page_does_not_exist(): void
    {
        Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
        ]);

        // Laravel does not clamp `?page=`: page 99 is an empty page even
        // though the register holds an event. Saying "no events" there would
        // be false, so the screen names the real condition.
        $response = $this->actingAs($this->manager())
            ->get(route('events.index', ['page' => 99]));

        $response->assertOk();
        $response->assertSee('Halaman ini tidak ada.');
        $response->assertDontSee('Belum ada event.');
    }

    public function test_the_rows_are_ordered_by_date_then_id(): void
    {
        // The ids and the dates disagree on purpose: the first event created
        // (the smaller id) has the later date, so a register that fell back to
        // the natural id order would render this list the other way round.
        $later = Event::factory()->create([
            'nama_event' => 'Event Kemudian',
            'tanggal_event' => '2026-12-20',
        ]);

        $earlier = Event::factory()->create([
            'nama_event' => 'Event Awal',
            'tanggal_event' => '2026-11-05',
        ]);

        // Two events on one date: the id decides the tie, in ascending order.
        Event::factory()->create([
            'nama_event' => 'Event Seri A',
            'tanggal_event' => '2026-11-12',
        ]);

        Event::factory()->create([
            'nama_event' => 'Event Seri B',
            'tanggal_event' => '2026-11-12',
        ]);

        // Sanity of the fixture itself: if the ids agreed with the dates the
        // test would prove nothing about the ordering.
        $this->assertLessThan($earlier->id, $later->id, 'The fixture does not disagree on ids and dates.');

        $response = $this->actingAs($this->manager())->get(route('events.index'));

        $response->assertOk();

        $this->assertSame(
            ['Event Awal', 'Event Seri A', 'Event Seri B', 'Event Kemudian'],
            $this->names($response->getContent()),
            'The register is not ordered by date, then by id.',
        );
    }

    public function test_the_paginator_windows_its_page_numbers(): void
    {
        // Eleven pages: the current page is the sixth, so a window of
        // ±2 plus the first and last page leaves two gaps to mark.
        Event::factory()->count(260)->create(['tanggal_event' => '2026-11-12']);

        $response = $this->actingAs($this->manager())
            ->get(route('events.index', ['page' => 6]));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The current page is text, marked for assistive technology, and not
        // a link to itself.
        $this->assertMatchesRegularExpression(
            '/aria-current="page"[^>]*> 6 <\/span>/',
            $html,
            'The current page is not marked with aria-current in text.',
        );
        $this->assertFalse(str_contains($html, 'page=6"'), 'The current page is still rendered as a link.');

        // The window: first and last, the current page and its two neighbours.
        foreach ([1, 4, 8, 11] as $page) {
            $this->assertStringContainsString(
                'page='.$page.'"',
                $html,
                "The window lost page {$page}.",
            );
        }

        // A page far from the current one is not a link: the whole register is
        // not painted.
        foreach ([2, 3, 9, 10] as $page) {
            $this->assertFalse(
                str_contains($html, 'page='.$page.'"'),
                "Page {$page} is rendered as a link although the window skips it.",
            );
        }

        // Exactly two gaps, at 1→4 and at 8→11, each marked by an ellipsis.
        $this->assertSame(2, substr_count($html, 'aria-hidden="true"'), 'The skipped pages are not marked by two ellipses.');

        // The caption and the prev/next controls stay.
        $this->assertStringContainsString('Halaman 6 dari 11', $html, 'The pagination caption is missing.');
        $this->assertStringContainsString('Sebelumnya', $html, 'The previous control is missing.');
        $this->assertStringContainsString('Berikutnya', $html, 'The next control is missing.');
    }

    public function test_the_search_survives_pagination(): void
    {
        Event::factory()->count(26)->sequence(static fn ($sequence): array => [
            'nama_event' => 'Seminar Teknologi '.str_pad((string) ($sequence->index + 1), 2, '0', STR_PAD_LEFT),
        ])->create(['tanggal_event' => '2026-11-12']);

        Event::factory()->create([
            'nama_event' => 'Pameran Produk',
            'tanggal_event' => '2026-11-12',
        ]);

        $response = $this->actingAs($this->manager())
            ->get(route('events.index', ['q' => 'Seminar']));

        $response->assertOk();

        $this->assertCount(25, $this->rows($response->getContent()), 'The filtered first page does not hold 25 rows.');

        // The link to the second page carries the search term: a visitor who
        // filtered must not land on page 2 of the unfiltered register.
        preg_match('/href="([^"]*page=2[^"]*)"/', $this->html($response->getContent()), $matches);

        $this->assertArrayHasKey(1, $matches, 'The paginator offers no second page.');

        parse_str((string) parse_url(html_entity_decode($matches[1]), PHP_URL_QUERY), $query);

        $this->assertSame('Seminar', $query['q'] ?? null, 'The second page link lost the search term.');
    }

    public function test_a_non_string_filter_value_does_not_break_the_list(): void
    {
        Event::factory()->create([
            'nama_event' => 'Event Rencana',
            'status_event' => EventStatus::Direncanakan,
        ]);

        Event::factory()->create([
            'nama_event' => 'Event Selesai',
            'status_event' => EventStatus::Selesai,
        ]);

        $manager = $this->manager();

        // A query string can carry an array (`?q[]=…`, `?status[]=…`). The
        // value is not a search term and not a status, so the list shows every
        // event: the screen renders, it never fails.
        foreach ([['q' => ['x']], ['status' => ['x']]] as $query) {
            $response = $this->actingAs($manager)->get(route('events.index', $query));

            $response->assertOk();

            $table = $this->table($response->getContent());

            $this->assertStringContainsString('Event Rencana', $table, 'A non-string filter hid an event.');
            $this->assertStringContainsString('Event Selesai', $table, 'A non-string filter hid an event.');
        }
    }

    public function test_the_empty_state_is_shown_when_there_are_no_events(): void
    {
        $response = $this->actingAs($this->manager())->get(route('events.index'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Belum ada event.', $html, 'The Indonesian empty state is missing.');
        $this->assertFalse(str_contains($html, '<table'), 'The empty list still renders a table.');

        // The create action arrived with the route that serves it (Task 16):
        // the empty state now offers the way to create the first event, and
        // the link resolves. The assertion is made on the block that follows
        // the empty-state marker, so the header's own button cannot satisfy
        // it.
        $emptyState = substr($html, (int) strpos($html, 'Belum ada event.'));

        $this->assertStringContainsString(
            'href="'.route('events.create').'"',
            $emptyState,
            'The empty state offers no working create action.',
        );
    }

    public function test_a_search_that_matches_nothing_shows_the_filtered_empty_state(): void
    {
        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $response = $this->actingAs($this->manager())
            ->get(route('events.index', ['q' => 'Tenda Roder']));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Tidak ada event yang cocok.', $html, 'The filtered empty state is missing.');
        $this->assertFalse(str_contains($html, '<table'), 'The filtered empty list still renders a table.');

        // The filtered empty state offers the way back to the full register.
        // The filter bar renders the same href unconditionally, so the
        // assertion is made on the block that follows the empty-state marker:
        // a page-wide presence check would be satisfied by the filter bar
        // alone and would prove nothing about this block.
        $emptyState = substr($html, (int) strpos($html, 'Tidak ada event yang cocok.'));

        $this->assertStringContainsString(
            'href="'.route('events.index').'"',
            $emptyState,
            'The filtered empty state offers no Reset link.',
        );
    }

    /**
     * A Manager — the role that holds every operational module and so the
     * baseline actor for the list's own behaviour.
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
     * The rendered table body, or an empty string when the page shows no table.
     *
     * The register is isolated from the rest of the page because the status
     * select renders the same status words as the rows: a presence assertion
     * on the whole page could be satisfied by a filter option instead of an
     * event.
     */
    private function table(string $content): string
    {
        preg_match('/<tbody>(.*?)<\/tbody>/s', $this->html($content), $matches);

        return $matches[1] ?? '';
    }

    /**
     * The rendered body rows, one string per event.
     *
     * @return list<string>
     */
    private function rows(string $content): array
    {
        preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $this->table($content), $matches);

        return $matches[1] ?? [];
    }

    /**
     * The rendered event names, in row order.
     *
     * @return list<string>
     */
    private function names(string $content): array
    {
        return array_map(
            fn (string $row): string => $this->cells($row)[1],
            $this->rows($content),
        );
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
