<?php

namespace Tests\Feature\Event;

use App\Enums\EventStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\KebutuhanEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The event detail screen — the information, the three tabs and the status
 * history (concept/05-event-management.md:57-71,
 * concept/pages/event-management.md:25-39).
 *
 * The detail is a read screen: every account that may read the event module
 * sees the event, its needs and its history, and a read-only account (the
 * Owner) sees no write control at all. The tab is a query parameter and the
 * status history is the event's own `ubah` audit rows, filtered to the ones
 * where the status actually moved.
 */
class EventDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_detail_shows_the_event_information(): void
    {
        $client = User::factory()->create(['peran' => Role::Client, 'nama' => 'Budi Santoso']);

        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'deskripsi' => 'Seminar tahunan untuk mitra.',
            'status_event' => EventStatus::DalamPersiapan,
            'client_id' => $client->id,
        ]);

        $response = $this->actingAs($this->manager())->get(route('events.show', $event));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The screen's own bilingual name, and every fact the specification
        // calls "informasi event lengkap".
        $this->assertStringContainsString('Detail Event', $html, 'The detail does not name the screen in Indonesian.');
        $this->assertStringContainsString('Event detail', $html, 'The detail does not name the screen in English.');

        $this->assertStringContainsString('Seminar Teknologi', $html, 'The detail lost the event name.');
        $this->assertStringContainsString('12 November 2026', $html, 'The detail does not render the Indonesian long date.');
        $this->assertStringContainsString('Bandung', $html, 'The detail lost the location.');
        $this->assertStringContainsString('Seminar tahunan untuk mitra.', $html, 'The detail lost the description.');
        $this->assertStringContainsString('Budi Santoso', $html, 'The detail does not name the linked client.');

        // The status is a hairline chip carrying its text: colour is never the
        // only signal.
        $this->assertMatchesRegularExpression(
            '/<span[^>]*border-hairline[^>]*>\s*Dalam Persiapan\s*<\/span>/',
            $html,
            'The detail does not render the status chip with its text.',
        );

        // The three tabs are links carrying the tab parameter, and the active
        // one says so in text as well as in `aria-current`.
        foreach (['kebutuhan', 'vendor', 'anggaran'] as $tab) {
            $this->assertStringContainsString(
                'href="'.route('events.show', ['event' => $event->id, 'tab' => $tab]).'"',
                $html,
                "The detail does not render the {$tab} tab link.",
            );
        }

        $this->assertStringContainsString('aria-current="page"', $html, 'The active tab is not marked for assistive technology.');
        $this->assertStringContainsString('Aktif / Active', $html, 'The active tab is marked by colour alone.');
    }

    public function test_the_owner_can_see_the_detail(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Kursi lipat',
        ]);

        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->get(route('events.show', $event));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The Owner reads: the event and its needs both render.
        $this->assertStringContainsString('Seminar Teknologi', $html, 'The Owner cannot see the event.');
        $this->assertStringContainsString('Kursi lipat', $html, 'The Owner cannot see the needs it may read.');

        // And no write control exists on the screen it may only read.
        $this->assertFalse(str_contains($html, 'Tambah Kebutuhan'), 'The Owner is offered the add-need action.');
        $this->assertFalse(
            str_contains($html, route('events.kebutuhan.create', $event)),
            'The Owner\'s detail links to the add-need screen.',
        );
        $this->assertFalse(
            str_contains($html, route('events.edit', $event)),
            'The Owner\'s detail links to the event edit screen.',
        );
        $this->assertFalse(
            str_contains($html, route('events.kebutuhan.edit', [$event, $need])),
            'The Owner\'s detail links to the need edit screen.',
        );
        $this->assertFalse(
            str_contains($html, route('events.kebutuhan.destroy', [$event, $need])),
            'The Owner\'s detail links to the need delete action.',
        );
        $this->assertFalse(str_contains($html, 'Hapus'), 'The Owner\'s detail offers the need delete control.');
    }

    public function test_a_staff_member_without_event_read_access_is_refused(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        // The account holds another module's grant, so the refusal is about the
        // event module and not about Staff accounts in general.
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Vendor->value => ['read' => true, 'write' => true],
            ],
        ]);

        $this->actingAs($staff)
            ->get(route('events.show', $event))
            ->assertForbidden();
    }

    public function test_a_client_is_refused(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)
            ->get(route('events.show', $event))
            ->assertForbidden();
    }

    public function test_the_status_history_lists_the_status_changes_with_the_actor_and_the_time(): void
    {
        // A frozen clock makes the rendered time an exact value rather than a
        // race against the second hand.
        $this->travelTo(Carbon::parse('2026-11-12 14:05:00'));

        $manager = User::factory()->create(['peran' => Role::Manager, 'nama' => 'Rina Manajer']);

        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'status_event' => EventStatus::Direncanakan,
        ]);

        // A real status change.
        $this->actingAs($manager)->post(route('events.update', $event), $this->eventPayload($event, [
            'status_event' => EventStatus::DalamPersiapan->value,
        ]))->assertRedirect(route('events.index'));

        // The model the next request branches from must be the saved state,
        // not the state it held before the first update.
        $event->refresh();

        // A field-only edit: the location moves, the status does not.
        $this->actingAs($manager)->post(route('events.update', $event), $this->eventPayload($event, [
            'lokasi' => 'Surabaya',
        ]))->assertRedirect(route('events.index'));

        $response = $this->actingAs($manager)->get(route('events.show', $event));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The history is the section below the tabs. It is isolated because the
        // information block also renders the new location: a page-wide check
        // would prove nothing about the history.
        $history = substr($html, (int) strpos($html, 'Riwayat status'));

        $this->assertStringContainsString('Direncanakan → Dalam Persiapan', $history, 'The history does not show the old status moving to the new one.');
        $this->assertStringContainsString('Rina Manajer', $history, 'The history shows no actor name.');
        $this->assertStringContainsString('12 November 2026 14:05', $history, 'The history does not show the Indonesian long date and the time.');

        // The field-only edit is not a status change: exactly one entry.
        $this->assertSame(1, substr_count($history, '<li'), 'A field-only edit was rendered as a status change.');
        $this->assertFalse(str_contains($history, 'Surabaya'), 'The history rendered a field edit as a status change.');
    }

    /**
     * The budget tab — Phase 4's own screen, the ledger of the event's lines
     * and their figures — and the unknown-tab fallback, which opens the
     * Kebutuhan tab instead of failing.
     */
    public function test_the_budget_tab_shows_the_ledger_and_an_unknown_tab_falls_back(): void
    {
        $manager = $this->manager();
        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            // The description is pinned: the screen's own copy is asserted
            // against the whole page, and a random sentence may hold a word
            // that reads like a phase name.
            'deskripsi' => 'Seminar tahunan untuk mitra.',
        ]);

        // The fallback opens the Kebutuhan tab, so the event needs a need for
        // the fallback to show one.
        KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Kursi lipat',
        ]);

        BudgetEvent::factory()->create([
            'event_id' => $event->id,
            'nama_anggaran' => 'Sewa tenda',
            'kategori_biaya' => 'Venue',
            'anggaran' => 10000000,
        ]);

        $tab = $this->actingAs($manager)
            ->get(route('events.show', ['event' => $event->id, 'tab' => 'anggaran']));

        $tab->assertOk();

        $tabHtml = $this->html($tab->getContent());

        // The real ledger's headings, each a bilingual pair in one label. The
        // nav renders its own words in two separate spans, so these pairs
        // belong to the ledger alone.
        $this->assertStringContainsString('Anggaran / Budget', $tabHtml, 'The budget tab does not name the budget in both languages.');
        $this->assertStringContainsString('Realisasi / Spent', $tabHtml, 'The budget tab does not name the realisation in both languages.');
        $this->assertStringContainsString('Sisa / Remaining', $tabHtml, 'The budget tab does not name the remaining amount in both languages.');

        // And the trailer the event's own figures live in.
        $this->assertStringContainsString('Total anggaran', $tabHtml, 'The budget tab has no trailer in Indonesian.');

        $this->assertFalse(str_contains($tabHtml, 'Phase'), 'The budget tab names a phase.');
        $this->assertFalse(str_contains($tabHtml, 'Fase'), 'The budget tab names a phase.');

        // An unknown tab value is not a tab: the screen falls back to the
        // default instead of failing.
        $fallback = $this->actingAs($manager)
            ->get(route('events.show', ['event' => $event->id, 'tab' => 'wat']));

        $fallback->assertOk();

        $this->assertStringContainsString(
            'Kursi lipat',
            $this->html($fallback->getContent()),
            'An unknown tab did not fall back to the Kebutuhan tab.',
        );
    }

    public function test_the_list_offers_the_view_action(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $manager = $this->manager();

        $response = $this->actingAs($manager)->get(route('events.index'));

        $response->assertOk();

        $row = $this->rowFor($this->html($response->getContent()), 'Seminar Teknologi');

        $this->assertTrue($row !== '', 'The event row was not found.');
        $this->assertTrue(str_contains($row, 'Lihat'), 'The row offers no view action.');
        $this->assertTrue(
            str_contains($row, 'href="'.route('events.show', $event).'"'),
            'The view action does not link to the detail screen.',
        );

        // Reading needs no write capability: the Owner's row carries the view
        // action and no mutation.
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $ownerResponse = $this->actingAs($owner)->get(route('events.index'));

        $ownerResponse->assertOk();

        $ownerRow = $this->rowFor($this->html($ownerResponse->getContent()), 'Seminar Teknologi');

        $this->assertTrue($ownerRow !== '', 'The Owner\'s event row was not found.');
        $this->assertTrue(str_contains($ownerRow, 'Lihat'), 'The Owner\'s row offers no view action.');
        $this->assertTrue(
            str_contains($ownerRow, 'href="'.route('events.show', $event).'"'),
            'The Owner\'s view action does not link to the detail screen.',
        );
        $this->assertFalse(str_contains($ownerRow, 'Edit'), 'The Owner\'s row offers the Edit action.');
    }

    public function test_the_empty_kebutuhan_tab_says_so_in_both_languages(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $response = $this->actingAs($this->manager())->get(route('events.show', $event));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The tab's own section: from the add control to the history heading.
        // Isolated so the information block above cannot satisfy the check.
        $start = strpos($html, 'Tambah Kebutuhan');
        $end = strpos($html, 'Riwayat status');

        $this->assertNotFalse($start, 'The tab\'s add control was not found.');
        $this->assertNotFalse($end, 'The history heading was not found.');
        $this->assertTrue($end > $start, 'The history heading is not below the tab section.');

        $tab = substr($html, $start, $end - $start);

        $this->assertFalse(str_contains($tab, '<table'), 'The empty tab rendered a needs table.');
        $this->assertStringContainsString('Belum ada kebutuhan.', $tab, 'The empty tab has no Indonesian empty state.');
    }

    public function test_the_empty_status_history_says_so_in_both_languages(): void
    {
        // A factory-created event has never moved status, so it has no `ubah`
        // audit row the history could render.
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $response = $this->actingAs($this->manager())->get(route('events.show', $event));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $start = strpos($html, 'Riwayat status');
        $end = strpos($html, 'Kembali ke daftar');

        $this->assertNotFalse($start, 'The history heading was not found.');
        $this->assertNotFalse($end, 'The end of the page was not found.');
        $this->assertTrue($end > $start, 'The history section is not before the page footer.');

        $history = substr($html, $start, $end - $start);

        $this->assertFalse(str_contains($history, '<li'), 'The empty history rendered an entry.');
        $this->assertStringContainsString('Belum ada perubahan status.', $history, 'The empty history has no Indonesian empty state.');
    }

    /**
     * A Manager — the role that holds every operational module and so the
     * baseline actor for the detail's own behaviour.
     */
    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    /**
     * An edit payload, as the browser submits it, with the given overrides.
     *
     * The event update route requires the whole payload, so the unchanged
     * fields are carried along.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function eventPayload(Event $event, array $overrides = []): array
    {
        return array_merge([
            'nama_event' => $event->nama_event,
            'tanggal_event' => $event->tanggal_event->toDateString(),
            'lokasi' => $event->lokasi,
            'deskripsi' => $event->deskripsi,
            'status_event' => $event->status_event->value,
            'client_id' => $event->client_id === null ? '' : (string) $event->client_id,
        ], $overrides);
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
     * The rendered table row of one event, or an empty string when no row
     * carries the event's name.
     */
    private function rowFor(string $content, string $eventName): string
    {
        foreach (explode('<tr', $content) as $row) {
            if (str_contains($row, $eventName)) {
                return $row;
            }
        }

        return '';
    }
}
