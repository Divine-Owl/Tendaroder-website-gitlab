<?php

namespace Tests\Feature;

use App\Budget\BudgetSummary;
use App\Dashboard\Metrics;
use App\Enums\Module;
use App\Enums\OrderKind;
use App\Enums\Role;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Pengeluaran;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Rupiah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The redacted review mode — the Web Manager's read of the Owner, the
 * Staff/Manager and the Client dashboards (concept/02-roles-permissions.md,
 * "Mode tinjauan / Review mode").
 *
 * The mode is a fact of the role, never a toggle: the same three URLs answer
 * 200 to a Web Manager with a banner and with the names and the money already
 * gone from the HTML. Nothing here is hidden by CSS — every assertion below
 * searches the response body as a string, so an `aria-label`, a `<details>`
 * fallback table and a `title` attribute are searched exactly like the visible
 * text.
 *
 * Every other role is untouched: the Owner, the Staff and the Client keep the
 * real rows, a guest still reaches the sign-in screen, and a Manager still
 * answers 403 on `/owner`.
 */
class ReviewModeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The distinctive strings the seed uses — one per redacted kind — and the
     * fragments that would betray them. None may appear on a review screen.
     *
     * @var list<string>
     */
    private const SECRETS = [
        'Rahasia Klien PT Alpha', // the event name
        'CV Sangat Rahasia', // the vendor name
        'Nama Klien Rahasia', // the client account name
        'Kategori Rahasia Alpha', // the cost category
        'Item Sangat Rahasia', // the requested item's snapshot name
        'Topik Rahasia Klien', // the consultation topic
        'Rahasia', // any fragment of the four above
    ];

    /**
     * The aggregates are memoised for a request, and one process runs the
     * whole suite: the memo is cleared around every test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Metrics::reset();
    }

    protected function tearDown(): void
    {
        Metrics::reset();

        parent::tearDown();
    }

    // ─────────────────────────────────────────────────────────────────
    // THE THREE SCREENS

    public function test_a_web_manager_opens_the_three_screens_in_review_mode(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        foreach (['/owner', '/dashboard', '/client'] as $path) {
            $response = $this->actingAs($webManager)->get($path);

            $response->assertOk();

            $response->assertSee('data-review-banner', false);

            // The banner is bilingual: Indonesian first, English beneath.
            $response->assertSee('Mode tinjauan — data disamarkan untuk analisis UI/UX.');
            $response->assertSee('Review mode — data is redacted for UI/UX analysis.');
        }
    }

    public function test_the_banner_comes_before_the_first_block(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $html = (string) $this->actingAs($webManager)->get('/owner')->assertOk()->getContent();

        $banner = strpos($html, 'data-review-banner');
        $heading = strpos($html, '<h1');

        $this->assertIsInt($banner, 'The review banner is not on the Owner screen.');
        $this->assertIsInt($heading, 'The Owner screen lost its heading.');
        $this->assertLessThan($heading, $banner, 'The review banner is not at the top of the screen.');
    }

    // ─────────────────────────────────────────────────────────────────
    // THE REDACTION

    public function test_no_name_and_no_amount_reaches_a_review_screen(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        foreach (['/owner', '/dashboard', '/client'] as $path) {
            $html = (string) $this->actingAs($webManager)->get($path)->assertOk()->getContent();

            foreach (self::SECRETS as $secret) {
                $this->assertStringNotContainsString(
                    $secret,
                    $html,
                    "[{$secret}] leaked into {$path} — the string is in the HTML, not hidden by CSS.",
                );
            }

            // No amount at all: the masked form is `Rp ••••••`, so any `Rp`
            // followed by a digit is a real figure that reached the page — in
            // the text, an aria-label, a `<details>` table or a title.
            $this->assertSame(
                0,
                preg_match('/Rp[0-9-]/', $html),
                "A real amount reached {$path}.",
            );

            foreach (['Rp77.777.777', '77.777.777', 'Rp78.777.777', '78.777.777', 'Rp50.555.555'] as $amount) {
                $this->assertStringNotContainsString($amount, $html, "[{$amount}] reached {$path}.");
            }

            // The masked form is what the page prints instead.
            $this->assertStringContainsString('Rp ••••••', $html, "{$path} does not print the masked amount.");
        }
    }

    public function test_the_deterministic_labels_carry_the_shape(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $owner = (string) $this->actingAs($webManager)->get('/owner')->assertOk()->getContent();
        $client = (string) $this->actingAs($webManager)->get('/client')->assertOk()->getContent();
        $staff = (string) $this->actingAs($webManager)->get('/dashboard')->assertOk()->getContent();

        // The per-event block and the exceptions list name the same row the
        // same way: the label registry is per request, so `Event A` in one
        // block is `Event A` in the next.
        $this->assertStringContainsString('Event A', $owner);
        $this->assertSame(2, substr_count($owner, '>Event A<'), 'The two Owner blocks do not agree on the label.');

        // The browsable scaffolding is still there: the per-event chart, its
        // fallback table and the five-figure ledger.
        $this->assertStringContainsString('<details', $owner);
        $this->assertSame(5, substr_count($owner, 'data-figure='));

        // The Client screen keeps its usage chart and its budget table, both
        // labelled rather than named.
        $this->assertStringContainsString('Event A', $client);
        $this->assertStringContainsString('width: ', $client);
        $this->assertStringContainsString('<table id="anggaran-event"', $client);

        // The Staff/Manager screen keeps its event block.
        $this->assertStringContainsString('Event A', $staff);
    }

    public function test_the_percentages_and_counts_still_render(): void
    {
        $event = $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        // The one percentage of the event's plan, through the one formatter.
        $percent = BudgetSummary::formatPercent(
            BudgetSummary::ofEvent($event)->usagePercentTenths(),
        );

        $this->assertNotSame('—', $percent, 'The seed carries no plan to divide by.');

        $client = (string) $this->actingAs($webManager)->get('/client')->assertOk()->getContent();

        $this->assertStringContainsString($percent, $client, 'The Client screen lost its usage percentage.');
        $this->assertStringContainsString('width: ', $client, 'The Client screen lost its chart.');

        $owner = (string) $this->actingAs($webManager)->get('/owner')->assertOk()->getContent();

        // The counts of the ledger and of the status stack are untouched.
        $this->assertStringContainsString('Total', $owner);
        $this->assertStringContainsString('%', $owner);

        $staff = (string) $this->actingAs($webManager)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('role="img"', $staff, 'The budget meter left the dashboard.');
        $this->assertStringContainsString('%', $staff, 'The budget meter lost its percentage.');
        $this->assertStringContainsString('Event berlangsung hari ini', $staff, 'The Today strip left the dashboard.');
    }

    public function test_no_query_parameter_and_no_header_turns_the_mode_off(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $crafted = [
            '/owner?review=0&mode=live',
            '/dashboard?redact=no&review=off',
            '/client?raw=1&mode=full',
        ];

        foreach ($crafted as $path) {
            $html = (string) $this->actingAs($webManager)
                ->withHeader('X-Review-Mode', 'off')
                ->get($path)
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('data-review-banner', $html, "{$path} dropped the banner.");
            $this->assertStringNotContainsString('Rahasia', $html, "{$path} rendered the real names.");
            $this->assertDoesNotMatchRegularExpression('/Rp[0-9-]/', $html, "{$path} rendered a real amount.");
        }
    }

    public function test_the_client_screen_renders_the_lowest_id_client(): void
    {
        $this->seedRegister();

        // A second client, created later, with a name of their own: never the
        // representative, so never read.
        $second = User::factory()->create(['peran' => Role::Client]);
        Event::factory()->create([
            'client_id' => $second->id,
            'nama_event' => 'Event Klien Kedua',
            'tanggal_event' => now()->addDays(12)->toDateString(),
        ]);

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $html = (string) $this->actingAs($webManager)->get('/client')->assertOk()->getContent();

        // The representative is the lowest id, and its (redacted) data fills
        // the page; the second client's row is nowhere.
        $this->assertStringContainsString('Event A', $html);
        $this->assertStringNotContainsString('Event Klien Kedua', $html);
        $this->assertStringNotContainsString('Event B', $html);

        // And the greeted account is the reader's, never the client's.
        $this->assertStringNotContainsString('rahasia@tendaroder.test', $html);
    }

    public function test_the_client_screen_renders_its_empty_state_with_no_client(): void
    {
        // No client account at all: the review read has nobody to stand for,
        // so the page renders its own empty state instead of borrowing a row.
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $html = (string) $this->actingAs($webManager)->get('/client')->assertOk()->getContent();

        $this->assertStringContainsString('data-review-banner', $html);
        $this->assertStringContainsString('Belum ada pemesanan.', $html);
        $this->assertStringContainsString('Belum ada anggaran.', $html);
    }

    // ─────────────────────────────────────────────────────────────────
    // THE OTHER ROLES

    public function test_a_real_owner_still_sees_the_real_rows(): void
    {
        $event = $this->seedRegister();

        $owner = User::factory()->create(['peran' => Role::Owner]);

        $html = (string) $this->actingAs($owner)->get('/owner')->assertOk()->getContent();

        $plan = BudgetSummary::ofEvent($event);

        $this->assertStringContainsString('Rahasia Klien PT Alpha', $html, 'The Owner lost the real event name.');
        $this->assertStringContainsString(Rupiah::format($plan->anggaran), $html, 'The Owner lost the real plan.');
        $this->assertStringContainsString(Rupiah::format($plan->realisasi), $html, 'The Owner lost the real spend.');
        $this->assertStringContainsString('Rp1.000.000', $html, 'The Owner lost the real overrun.');
        $this->assertStringNotContainsString('data-review-banner', $html, 'The Owner was put in review mode.');
    }

    public function test_a_staff_still_sees_their_own_dashboard(): void
    {
        $this->seedRegister();

        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
                Module::Budgeting->value => ['read' => true, 'write' => false],
            ],
        ]);

        $html = (string) $this->actingAs($staff)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('Rahasia Klien PT Alpha', $html, 'The Staff lost the real event name.');
        $this->assertStringContainsString(
            Rupiah::format(BudgetSummary::ofQuery(BudgetEvent::query())->anggaran),
            $html,
            'The Staff lost the real budget figure.',
        );
        $this->assertStringNotContainsString('data-review-banner', $html, 'The Staff was put in review mode.');
    }

    public function test_a_client_still_sees_their_own_rows(): void
    {
        $event = $this->seedRegister();

        $client = User::query()->where('peran', Role::Client)->orderBy('id')->firstOrFail();

        $html = (string) $this->actingAs($client)->get('/client')->assertOk()->getContent();

        $this->assertStringContainsString('Rahasia Klien PT Alpha', $html, 'The Client lost the real event name.');
        $this->assertStringContainsString('Item Sangat Rahasia', $html, 'The Client lost the real item name.');
        $this->assertStringContainsString(
            Rupiah::format(BudgetSummary::ofEvent($event)->anggaran),
            $html,
            'The Client lost the real plan.',
        );
        $this->assertStringNotContainsString('data-review-banner', $html, 'The Client was put in review mode.');
    }

    public function test_a_guest_is_sent_to_the_sign_in_screen(): void
    {
        $this->get('/owner')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));

        // `/client` is armed with its own gate: a guest answers 401 there, the
        // shape the screen has always had.
        $this->get('/client')->assertStatus(401);
    }

    public function test_a_manager_is_still_refused_on_the_owner_screen(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->actingAs($manager)->get('/owner')->assertForbidden();
    }

    public function test_the_admin_screen_links_the_three_review_screens(): void
    {
        User::factory()->create(['peran' => Role::WebManager]);

        $webManager = User::query()->where('peran', Role::WebManager)->sole();

        $html = (string) $this->actingAs($webManager)->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('Tinjau UI', $html);
        $this->assertStringContainsString(route('owner.dashboard'), $html);
        $this->assertStringContainsString(route('client.dashboard'), $html);
        $this->assertStringContainsString(route('dashboard'), $html);
    }

    // ─────────────────────────────────────────────────────────────────
    // THE SEED

    /**
     * One event of the lowest-id client, carrying the distinctive names and
     * the distinctive amounts every assertion above searches for.
     *
     * The plan is 77.777.777 (plus a second, overspent line of 1.000.000), the
     * realisation 50.555.555 — a whole 65% of the planned line, so the
     * percentage is a figure a shape assertion can name.
     */
    private function seedRegister(): Event
    {
        $client = User::factory()->create([
            'peran' => Role::Client,
            'nama' => 'Nama Klien Rahasia',
            'email' => 'rahasia@tendaroder.test',
        ]);

        Vendor::factory()->create(['nama_vendor' => 'CV Sangat Rahasia']);

        $event = Event::factory()->create([
            'client_id' => $client->id,
            'nama_event' => 'Rahasia Klien PT Alpha',
            'tanggal_event' => now()->addDays(5)->toDateString(),
            'lokasi' => 'Bekasi',
        ]);

        $plan = BudgetEvent::factory()->create([
            'event_id' => $event->id,
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Kategori Rahasia Alpha',
            'anggaran' => 77_777_777,
        ]);

        Pengeluaran::factory()->create([
            'budget_event_id' => $plan->id,
            'jumlah' => 50_555_555,
        ]);

        // A second line, overspent: it gives the Owner screen an exception row
        // that names both the event and the category.
        $over = BudgetEvent::factory()->create([
            'event_id' => $event->id,
            'nama_anggaran' => 'Konsumsi',
            'kategori_biaya' => 'Konsumsi Rahasia',
            'anggaran' => 1_000_000,
        ]);

        Pengeluaran::factory()->create([
            'budget_event_id' => $over->id,
            'jumlah' => 2_000_000,
        ]);

        // A booking with an item, and a consultation with a free topic: the
        // two kinds of order the Client screen lists.
        $booking = Order::factory()->create([
            'client_id' => $client->id,
            'jenis' => OrderKind::Pemesanan,
            'event_id' => $event->id,
            'tanggal_acara' => now()->addDays(5)->toDateString(),
        ]);

        OrderItem::factory()->create([
            'order_id' => $booking->id,
            'nama_item' => 'Item Sangat Rahasia',
            'harga_contoh' => 500_000,
            'jumlah' => 2,
        ]);

        Order::factory()->consultation()->create([
            'client_id' => $client->id,
            'topik' => 'Topik Rahasia Klien',
        ]);

        return $event;
    }
}
