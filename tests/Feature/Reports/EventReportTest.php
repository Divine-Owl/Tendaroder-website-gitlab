<?php

namespace Tests\Feature\Reports;

use App\Enums\EventStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The event report's screen (concept/08-reports-audit.md:38-46,
 * concept/pages/reports.md:25-29).
 *
 * The screen shows the live events with their columns, narrows them by the
 * status and the period, and counts them per status above the table. It
 * writes nothing and audits nothing.
 */
class EventReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_event_report_lists_the_events_with_their_columns(): void
    {
        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-01-12',
            'lokasi' => 'Bandung',
            'status_event' => EventStatus::DalamPersiapan,
        ]);

        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'event']));

        $response->assertOk();

        $rows = $this->rows($response->getContent());

        $this->assertCount(1, $rows, 'The report does not hold exactly the one recorded event.');

        // The five columns, in order: ID, name, the Indonesian long date, the
        // location and the status.
        $this->assertSame(
            [(string) $event->id, 'Seminar Teknologi', '12 Januari 2026', 'Bandung', 'Dalam Persiapan'],
            $this->cells($rows[0]),
        );

        // The status is a chip that carries its text: colour is never the
        // only signal.
        preg_match_all('/<td[^>]*>(.*?)<\/td>/s', $rows[0], $cells);

        $status = $cells[1][4] ?? '';

        $this->assertStringContainsString('border border-hairline', $status, 'The status is not a hairline chip.');
        $this->assertStringContainsString('Dalam Persiapan', $status, 'The status chip does not carry its text.');

        // The figures are right-aligned and tabular (concept/11-ui-visual-direction.md:272).
        $this->assertMatchesRegularExpression(
            '/<td class="[^"]*text-right[^"]*tabular-nums">\s*'.$event->id.'\s*<\/td>/',
            $rows[0],
            'The ID cell is not right-aligned and tabular.',
        );
    }

    public function test_the_status_filter_narrows_the_report(): void
    {
        Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'status_event' => EventStatus::DalamPersiapan,
        ]);

        Event::factory()->create([
            'nama_event' => 'Pameran Produk',
            'status_event' => EventStatus::Direncanakan,
        ]);

        $response = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'event',
            'status' => EventStatus::DalamPersiapan->value,
        ]));

        $response->assertOk();

        $rows = $this->rows($response->getContent());

        $this->assertCount(1, $rows, 'The status filter did not narrow the report.');
        $this->assertStringContainsString('Seminar Teknologi', $rows[0]);
        $this->assertFalse(str_contains($rows[0], 'Pameran Produk'), 'The status filter kept the other event.');
    }

    public function test_the_period_filter_narrows_the_report(): void
    {
        Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-05-10',
        ]);

        Event::factory()->create([
            'nama_event' => 'Pameran Produk',
            'tanggal_event' => '2026-08-10',
        ]);

        $response = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'event',
            'from' => '2026-04-01',
            'to' => '2026-06-30',
        ]));

        $response->assertOk();

        $rows = $this->rows($response->getContent());

        $this->assertCount(1, $rows, 'The period filter did not narrow the report.');
        $this->assertStringContainsString('Seminar Teknologi', $rows[0]);
        $this->assertFalse(str_contains($rows[0], 'Pameran Produk'), 'The period filter kept the event outside it.');
    }

    public function test_the_report_paginates_at_twenty_five_and_carries_the_filters(): void
    {
        Event::factory()->count(26)->create(['status_event' => EventStatus::Direncanakan]);

        $response = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'event',
            'status' => EventStatus::Direncanakan->value,
        ]));

        $response->assertOk();

        $this->assertCount(25, $this->rows($response->getContent()), 'The first page does not hold 25 rows.');

        $content = $response->getContent();

        preg_match('/<a href="([^"]*page=2[^"]*)"/', $content, $matches);

        $href = html_entity_decode($matches[1] ?? '');

        $this->assertStringContainsString('report=event', $href, 'The page link does not carry the report.');
        $this->assertStringContainsString('status=Direncanakan', $href, 'The page link does not carry the filter.');
    }

    public function test_the_empty_report_says_so(): void
    {
        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'event']));

        $response->assertOk();

        $content = $response->getContent();

        $this->assertStringContainsString('Belum ada data.', $content, 'The empty report does not say so.');
    }

    public function test_the_filtered_empty_report_says_so(): void
    {
        Event::factory()->create(['status_event' => EventStatus::Direncanakan]);

        $response = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'event',
            'status' => EventStatus::Selesai->value,
        ]));

        $response->assertOk();

        $content = $response->getContent();

        $this->assertStringContainsString('Tidak ada data pada filter ini.', $content, 'The filtered report does not say so.');
    }

    public function test_an_out_of_range_page_says_the_page_does_not_exist(): void
    {
        Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $response = $this->actingAs($this->manager())->get(route('reports.index', [
            'report' => 'event',
            'page' => 3,
        ]));

        $response->assertOk();

        $content = $response->getContent();

        $this->assertStringContainsString('Halaman ini tidak ada.', $content, 'The out-of-range page does not say so.');

        // The register still holds an event: saying "no data" there would be
        // a lie.
        $this->assertFalse(
            str_contains($content, 'Tidak ada data pada filter ini.'),
            'The out-of-range page claims the filtered report is empty.',
        );
        $this->assertFalse(
            str_contains($content, 'Belum ada data.'),
            'The out-of-range page claims the report holds nothing.',
        );
    }

    public function test_the_summary_counts_events_per_status(): void
    {
        Event::factory()->count(2)->create(['status_event' => EventStatus::DalamPersiapan]);

        $response = $this->actingAs($this->manager())->get(route('reports.index', ['report' => 'event']));

        $response->assertOk();

        $summary = $this->summary($response->getContent());

        // Every status of the enum, with its own count: a distribution with
        // a missing row reads as a bug.
        foreach (EventStatus::cases() as $status) {
            $count = $status === EventStatus::DalamPersiapan ? 2 : 0;

            $this->assertMatchesRegularExpression(
                '/<span[^>]*>\s*'.$count.'\s*<\/span>\s*<span[^>]*>\s*'.preg_quote(tval($status->label()), '/').'\s*<\/span>/',
                $summary,
                "The summary does not carry ".tval($status->label())." with its count of {$count}.",
            );
        }

        // The total beside them.
        $this->assertMatchesRegularExpression(
            '/<span[^>]*>\s*2\s*<\/span>\s*<span[^>]*>\s*Total\s*<\/span>/',
            $summary,
            'The summary does not carry the total.',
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
     * The summary block, isolated from the table below it.
     *
     * The realisation figure appears in the summary and in the row of the
     * line that carries it, so a page-wide assertion would be satisfied by
     * the table and would prove nothing about the summary.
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
