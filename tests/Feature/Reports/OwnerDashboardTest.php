<?php

namespace Tests\Feature\Reports;

use App\Dashboard\Metrics;
use App\Enums\BudgetEventStatus;
use App\Enums\EventVendorStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\Pengeluaran;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Owner's dashboard (concept/08-reports-audit.md:16-24,
 * concept/pages/owner-overview.md).
 *
 * The screen is the Owner's read-only reporting surface: every row on it is
 * counted live from the operational tables, and the provider writes nothing
 * — no form and no POST route. The screen is the Owner's alone, so every
 * other role is refused 403 on the server before a row is read, and a guest
 * is sent to the sign-in screen.
 *
 * The route names itself `owner.dashboard` on the path `/owner` — the same
 * path and the same name the Phase 1 `landing` placeholder used, so the
 * Owner's sign-in mode and the `Role::dashboard` landing still land here.
 * There is no second route beside it.
 */
class OwnerDashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The five cards the screen counts, in the order the view lists them.
     *
     * @var array<int, array{figure: string, id: string}>
     */
    private const CARDS = [
        ['figure' => '0', 'id' => 'Jumlah event'],
        ['figure' => '0', 'id' => 'Jumlah vendor'],
        ['figure' => 'Rp0', 'id' => 'Total anggaran'],
        ['figure' => 'Rp0', 'id' => 'Total pengeluaran'],
        ['figure' => '0', 'id' => 'Menunggu persetujuan'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // The aggregate memo lives for the life of the process, and the suite
        // runs in one process: without a reset each test would read the first
        // test's figures.
        Metrics::reset();
    }

    protected function tearDown(): void
    {
        Metrics::reset();

        parent::tearDown();
    }

    public function test_the_owner_reads_the_dashboard(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->get('/owner');

        $response->assertOk();

        $content = $response->getContent();

        // The title, the navigation links and every card's label are here.
        $this->assertStringContainsString(
            'Ringkasan Owner',
            $this->text($content),
            'The dashboard does not carry the title.',
        );

        foreach (self::CARDS as $card) {
            $this->assertStringContainsString(
                $card['id'],
                $this->text($content),
                "The card [{$card['id']}] does not draw its label.",
            );
        }

        foreach (['owner.approvals.index', 'reports.index', 'owner.audit.index'] as $name) {
            $this->assertStringContainsString(
                route($name),
                $content,
                "The nav row does not link to [{$name}].",
            );
        }
    }

    public function test_the_empty_state_counts_the_zeroes(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->get('/owner');

        $response->assertOk();

        $this->assertSame(
            self::CARDS,
            $this->renderedCards($response->getContent()),
            'The cards do not carry the zeroes of an empty register.',
        );
    }

    public function test_a_rejected_budget_does_not_inflate_the_owner_total(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $event = Event::factory()->create();

        BudgetEvent::factory()->create([
            'event_id' => $event->id,
            'nama_anggaran' => 'Disetujui',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        BudgetEvent::factory()->create([
            'event_id' => $event->id,
            'nama_anggaran' => 'Ditolak',
            'anggaran' => 90_000_000,
            'status_budget' => BudgetEventStatus::Ditolak,
        ]);

        $content = $this->actingAs($owner)->get('/owner')->assertOk()->getContent();

        // The card must read the same basis every report uses. A raw sum put
        // the owner's headline above the reports it links to (Rp90.000.000
        // against Rp10.000.000 here).
        $this->assertSame(
            ['figure' => 'Rp10.000.000', 'id' => 'Total anggaran'],
            $this->card($content, 'Total anggaran'),
        );
    }

    public function test_the_cards_hold_demo_when_sample_data_is_seeded(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        $vendorA = Vendor::factory()->create(['nama_vendor' => 'Tenda Utama']);
        $vendorB = Vendor::factory()->create(['nama_vendor' => 'Light profesional']);

        $budget = BudgetEvent::factory()->create([
            'event_id' => $event->id,
            'nama_anggaran' => 'Penyewaan Tenda',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::MenungguPersetujuan,
        ]);

        Pengeluaran::factory()->create([
            'budget_event_id' => $budget->id,
            'jumlah' => 8_500_000,
        ]);

        EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendorA->id,
            'status_vendor' => EventVendorStatus::MenungguPersetujuan,
        ]);

        $response = $this->actingAs($owner)->get('/owner');

        $response->assertOk();

        // Every card now reads a live number, not a zero it does not own.
        $this->assertSame(
            [
                'figure' => '1',
                'id' => 'Jumlah event',
            ],
            $this->card($response->getContent(), 'Jumlah event'),
        );

        $this->assertSame(
            [
                'figure' => '2',
                'id' => 'Jumlah vendor',
            ],
            $this->card($response->getContent(), 'Jumlah vendor'),
        );

        $this->assertSame(
            [
                'figure' => 'Rp10.000.000',
                'id' => 'Total anggaran',
            ],
            $this->card($response->getContent(), 'Total anggaran'),
        );

        $this->assertSame(
            [
                'figure' => 'Rp8.500.000',
                'id' => 'Total pengeluaran',
            ],
            $this->card($response->getContent(), 'Total pengeluaran'),
        );

        // The budget queue and the cooperation queue are both counting the
        // pending decisions: the pending approvals were seeded by one
        // meeting in both queues, so the total is two.
        $this->assertSame(
            [
                'figure' => '2',
                'id' => 'Menunggu persetujuan',
            ],
            $this->card($response->getContent(), 'Menunggu persetujuan'),
        );
    }

    public function test_an_owner_without_administration_sees_the_cards(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        Event::factory()->count(3)->create();
        Vendor::factory()->count(4)->create();

        $figures = $this->renderedCards($this->actingAs($owner)->get('/owner')->getContent());

        $this->assertSame('3', $this->cardMap($figures)['Jumlah event']['figure']);
        $this->assertSame('4', $this->cardMap($figures)['Jumlah vendor']['figure']);
    }

    public function test_every_role_but_the_owner_is_refused(): void
    {
        // A guest is sent to the sign-in screen: the guard is the router,
        // not the controller.
        $this->get('/owner')->assertRedirect(route('login'));

        // The Web Manager is not refused: it opens the screen in review mode,
        // with every name and amount redacted (tests/Feature/ReviewModeTest.php).
        foreach ([Role::Manager, Role::Staff, Role::Client] as $role) {
            $account = User::factory()->create(['peran' => $role]);

            $this->actingAs($account)->get('/owner')->assertForbidden();
        }

        // A Staff account that can mutate the event module is refused too —
        // the capability that grants `read` is exactly the one that cannot
        // hold an Owner-only screen.
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => true],
            ],
        ]);

        $this->actingAs($staff)->get('/owner')->assertForbidden();
    }

    public function test_the_screen_offers_no_form_and_the_route_offers_no_write(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $content = $this->actingAs($owner)->get('/owner')->getContent();

        // The sign-out is the only form: it ends the session, it writes no
        // data, and a read-only screen still has to let its reader leave.
        $content = $this->withoutSignOut($content);

        $this->assertStringNotContainsString('<form', $content);
        $this->assertStringNotContainsString('method="POST"', $content);

        // The router answers the verb of the route it registered: `GET` only.
        $this->actingAs($owner)->post('/owner')->assertStatus(405);
        $this->actingAs($owner)->patch('/owner')->assertStatus(405);
    }

    /**
     * The figures and the labels the five cards render, in card order.
     *
     * The cards render a single, active-language label (the `x-card`
     * component draws only the Indonesian caps label now — the English
     * companion line was retired in the single-locale sweep). The class
     * attribute ends with `">`; the regex must expect the quote as well as
     * the closing tag of the paragraph it is holding.
     *
     * @return list<array{figure: string, id: string}>
     */
    private function renderedCards(string $html): array
    {
        $cards = [];

        // The dashboard's quiet ledger carries one `data-figure` per figure, so
        // the assertion reads a hook rather than a class list that a redesign
        // would invalidate.
        preg_match_all(
            '#<div data-figure="(.*?)"[^>]*>(.*?)</div>#s',
            $html,
            $matches,
        );

        foreach ($matches[0] as $index => $match) {
            preg_match('#<dd[^>]*>(.*?)</dd>#s', $matches[2][$index], $figure);

            $cards[] = [
                'figure' => trim(strip_tags($figure[1] ?? '')),
                'id' => trim(strip_tags($matches[1][$index])),
            ];
        }

        return $cards;
    }

    /**
     * The one card the figure's label names.
     *
     * @return array{figure: string, id: string}
     */
    private function card(string $html, string $labelId): array
    {
        $cards = [];

        foreach ($this->renderedCards($html) as $card) {
            if ($card['id'] === $labelId) {
                return $card;
            }
        }

        throw new \InvalidArgumentException("No card named [$labelId] on the dashboard.");
    }

    /**
     * The cards indexed by their Indonesian label.
     *
     * @param  list<array{figure: string, id: string}>  $cards
     * @return array<string, array{figure: string}>
     */
    private function cardMap(array $cards): array
    {
        return array_reduce(
            $cards,
            static fn (array $carry, array $card): array => $carry + [$card['id'] => ['figure' => $card['figure']]],
            []
        );
    }

    /**
     * The page's text with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function text(string $content): string
    {
        return trim((string) preg_replace('/\s+/', ' ', strip_tags($content)));
    }
}
