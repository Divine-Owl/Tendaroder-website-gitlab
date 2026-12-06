<?php

namespace Tests\Feature\Public;

use App\Enums\JenisAcara;
use App\Enums\OrderKind;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\CatalogItem;
use App\Models\Order;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event as EventFacade;
use RuntimeException;
use Tests\TestCase;

/**
 * The booking form (Task 31) — the gate, the form and the order it writes.
 *
 * The gate is a screen, not a middleware: a Guest sees the alert with the two
 * links, and the refusal lives in the POST. These tests pin both halves, and
 * the transaction that writes the order, its items and the audit row together.
 */
class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_sees_the_gate_and_no_form(): void
    {
        $response = $this->get('/booking');

        $response->assertOk();

        // The alert, in both languages — the locale is a cookie, so the
        // English assertion renders the page in English.
        $response->assertSee('Pemesanan tersedia untuk akun Client yang terdaftar — masuk, atau daftar dulu.');
        $this->withCookie('tendaroder-locale', 'en')
            ->get('/booking')
            ->assertSee('Booking is for registered Client accounts — sign in, or register first.');

        // The two links, each carrying the page the visitor came from.
        $response->assertSee(route('login', ['intended' => '/booking']), false);
        $response->assertSee(route('register', ['intended' => '/booking']), false);

        // And the session remembers it too: the sign-in and the registration
        // both read the stored destination, so the visitor lands back here.
        $response->assertSessionHas('url.intended', '/booking');

        // No form at all: a disabled form is a lie.
        $response->assertDontSee('<form', false);
    }

    public function test_a_guest_cannot_submit(): void
    {
        $response = $this->post('/booking', [
            'jenis_acara' => 'event',
            'tanggal_acara' => now()->addDay()->toDateString(),
            'lokasi' => 'Bekasi',
        ]);

        $response->assertRedirect(route('login'));

        // The intended URL is stored, so the sign-in sends the visitor back
        // to the page they asked for. The framework derives it from the
        // referring page, so the test pins that one is stored rather than
        // which one.
        $response->assertSessionHas('url.intended');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_client_sees_the_form_with_the_account_details_as_text(): void
    {
        $client = User::factory()->create([
            'peran' => Role::Client,
            'email' => 'client@tendaroder.test',
            'telepon' => '081234567890',
        ]);

        $item = CatalogItem::factory()->approved()->create(['nama' => 'Tenda Roder']);

        $response = $this->actingAs($client)->get('/booking');

        $response->assertOk();
        $response->assertSee('<form method="POST"', false);

        // The six fields of the specification, in its order.
        $response->assertSee('name="jenis_acara"', false);
        $response->assertSee('name="tanggal_acara"', false);
        $response->assertSee('name="lokasi"', false);
        $response->assertSee('name="keterangan"', false);

        // The checklist: one line per tier of the approved item.
        $response->assertSee('name="items[]"', false);
        $response->assertSee('Tenda Roder — 4×6');
        $response->assertSee('Tenda Roder — 6×8');
        $response->assertSee('Tenda Roder — 10×20');

        // The account's details are rendered as text.
        $response->assertSee('client@tendaroder.test');
        $response->assertSee('081234567890');

        // And never as an input: a posted value is a value a crafted request
        // can change.
        $response->assertDontSee('value="client@tendaroder.test"', false);
        $response->assertDontSee('value="081234567890"', false);
    }

    public function test_the_booking_page_shows_an_items_description_and_omits_the_line_when_absent(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        CatalogItem::factory()->approved()->create([
            'nama' => 'Tenda Bazar',
            'deskripsi' => 'Tenda untuk bazar dan pasar malam.',
        ]);
        CatalogItem::factory()->approved()->create([
            'nama' => 'Sound System',
            'deskripsi' => null,
        ]);

        $html = (string) $this->actingAs($client)->get('/booking')->getContent();

        // The item with a description shows it, verbatim, beneath the name.
        $this->assertTrue(str_contains($html, 'Tenda untuk bazar dan pasar malam.'));

        // A muted description line renders only for an item that has one — one
        // line per tier — so the description-less item contributes no line.
        preg_match_all('/<p class="mt-1 pl-7 text-sm text-ink-70">/', $html, $lines);
        $this->assertCount(3, $lines[0]);
    }

    public function test_the_catalogue_link_preselects_the_items_cheapest_size(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);
        $item = CatalogItem::factory()->approved()->create(['nama' => 'Tenda Roder']);

        $basic = $item->packages()->where('tier', '4×6')->firstOrFail();
        $standard = $item->packages()->where('tier', '6×8')->firstOrFail();

        // The catalogue's "Pesan" link names the item (concept/pages/booking.md
        // and the catalogue's own card), and the form checks that item's cheapest
        // package — and nothing else.
        $response = $this->actingAs($client)->get('/booking?item='.$item->slug);

        $response->assertOk();

        $this->assertSame([$basic->id], $this->checkedPackages($response->getContent()));
        $this->assertNotContains($standard->id, $this->checkedPackages($response->getContent()));
    }

    public function test_a_failed_booking_keeps_what_the_client_typed(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);
        $item = CatalogItem::factory()->approved()->create();
        $basic = $item->packages()->where('tier', '4×6')->firstOrFail();

        $date = now()->addDays(3)->toDateString();

        // The location is missing, so the submit fails.
        $response = $this->actingAs($client)->post('/booking', [
            'jenis_acara' => 'pernikahan_lamaran',
            'tanggal_acara' => $date,
            'lokasi' => '',
            'keterangan' => 'Permintaan tenda untuk acara.',
            'items' => [$basic->id],
        ]);

        // The submit comes back to the form, not to the home page.
        $response->assertRedirect(route('booking'));
        $response->assertSessionHasErrors(['lokasi' => 'Lokasi acara wajib diisi']);

        $form = $this->withSessionCookie()->get('/booking');

        $form->assertOk();

        // What the Client typed is still there...
        $form->assertSee('value="'.$date.'"', false);
        $form->assertSee('Permintaan tenda untuk acara.');

        // ...and the checked box is still checked.
        $this->assertSame([$basic->id], $this->checkedPackages($form->getContent()));
    }

    public function test_a_package_id_that_is_not_a_number_is_refused_on_its_own_item(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $response = $this->actingAs($client)->post('/booking', $this->bookingPayload([
            'items' => ['bukan-angka'],
        ]));

        // The failure lands on the item it guards, and the message is the
        // bilingual one — never the framework's English default.
        $response->assertSessionHasErrors(['items.0' => 'Nilai item katalog tidak valid']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_signed_in_non_client_sees_the_gate_and_is_refused_on_submit(): void
    {
        $staff = User::factory()->create(['peran' => Role::Staff]);

        $response = $this->actingAs($staff)->get('/booking');

        $response->assertOk();
        $response->assertSee(route('dashboard'), false);
        $response->assertDontSee('<form', false);

        $post = $this->actingAs($staff)->post('/booking', [
            'jenis_acara' => 'event',
            'tanggal_acara' => now()->addDay()->toDateString(),
            'lokasi' => 'Bekasi',
        ]);

        $post->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_booking_writes_the_order_its_items_and_one_audit_row(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);
        $item = CatalogItem::factory()->approved()->create(['nama' => 'Tenda Roder']);

        $basic = $item->packages()->where('tier', '4×6')->firstOrFail();
        $standard = $item->packages()->where('tier', '6×8')->firstOrFail();

        $this->actingAs($client)->post('/booking', $this->bookingPayload([
            'items' => [$basic->id, $standard->id],
        ]))->assertRedirect(route('client.dashboard'));

        $order = Order::query()->sole();

        $this->assertSame(OrderStatus::Diajukan, $order->status);
        $this->assertSame(OrderKind::Pemesanan, $order->jenis);
        $this->assertSame($client->id, $order->client_id);
        $this->assertSame(JenisAcara::PernikahanLamaran, $order->jenis_acara);
        $this->assertSame('Bekasi', $order->lokasi);
        $this->assertNull($order->event_id);
        $this->assertNull($order->alasan_penolakan);

        // One line per checked package, carrying the snapshot of what the
        // Client saw.
        $this->assertCount(2, $order->items);

        $line = $order->items->firstWhere('tier', '4×6');

        $this->assertSame('Tenda Roder', $line->nama_item);
        $this->assertSame('4×6', $line->tier);
        $this->assertSame(1_500_000, $line->harga_contoh);
        $this->assertSame(1, $line->jumlah);
        $this->assertSame($basic->id, $line->catalog_package_id);

        // Exactly one audit row, on the order itself.
        $audit = AuditLog::query()->where('entity', 'event')->where('action', 'buat')->get();

        $this->assertCount(1, $audit);
        $this->assertSame($client->id, $audit->first()->actor_id);
        $this->assertSame($order->id, $audit->first()->entity_id);
        $this->assertSame($order->id, $audit->first()->after_value['id_pesanan']);
        $this->assertSame('pemesanan', $audit->first()->after_value['jenis']);
        $this->assertSame('Diajukan', $audit->first()->after_value['status_pesanan']);
    }

    public function test_the_audit_payload_never_carries_another_clients_data(): void
    {
        $client = User::factory()->create([
            'peran' => Role::Client,
            'nama' => 'Client Satu',
            'email' => 'satu@tendaroder.test',
        ]);

        $other = User::factory()->create([
            'peran' => Role::Client,
            'nama' => 'Client Dua',
            'email' => 'dua@tendaroder.test',
        ]);

        $this->actingAs($client)->post('/booking', $this->bookingPayload())
            ->assertRedirect(route('client.dashboard'));

        $payload = AuditLog::query()->where('entity', 'event')->sole()->after_value;

        $this->assertSame($client->id, $payload['client_id']);
        $this->assertNotSame($other->id, $payload['client_id']);

        // The other Client's own facts are nowhere in the payload.
        $encoded = json_encode($payload);

        $this->assertStringNotContainsString('dua@tendaroder.test', $encoded);
        $this->assertStringNotContainsString('Client Dua', $encoded);
    }

    public function test_a_crafted_client_id_status_or_jenis_is_ignored(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);
        $other = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)->post('/booking', $this->bookingPayload([
            'client_id' => $other->id,
            'status' => 'Dikonfirmasi',
            'jenis' => 'konsultasi',
        ]))->assertRedirect(route('client.dashboard'));

        $order = Order::query()->sole();

        $this->assertSame($client->id, $order->client_id);
        $this->assertSame(OrderStatus::Diajukan, $order->status);
        $this->assertSame(OrderKind::Pemesanan, $order->jenis);
    }

    public function test_the_event_type_date_and_location_are_required(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $response = $this->actingAs($client)->post('/booking', []);

        $response->assertSessionHasErrors([
            'jenis_acara' => 'Jenis acara wajib diisi',
            'tanggal_acara' => 'Tanggal acara wajib diisi',
            'lokasi' => 'Lokasi acara wajib diisi',
        ]);

        $this->assertDatabaseCount('orders', 0);

        // Each message, in both languages, under its own field.
        $this->withSessionCookie()->get('/booking')
            ->assertOk()
            ->assertSeeInOrder([
                'Jenis acara wajib diisi',
                'The event type is required',
                'Tanggal acara wajib diisi',
                'The event date is required',
                'Lokasi acara wajib diisi',
                'The event location is required',
            ]);
    }

    public function test_a_past_date_is_refused(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)->post('/booking', $this->bookingPayload([
            'tanggal_acara' => now()->subDay()->toDateString(),
        ]))->assertSessionHasErrors([
            'tanggal_acara' => 'Tanggal acara tidak boleh di masa lalu',
        ]);

        $this->assertDatabaseCount('orders', 0);

        // Today is a booking date.
        $this->actingAs($client)->post('/booking', $this->bookingPayload([
            'tanggal_acara' => now()->toDateString(),
        ]))->assertRedirect(route('client.dashboard'));

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_an_unapproved_package_cannot_be_requested(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);
        $item = CatalogItem::factory()->pending()->create();
        $package = $item->packages()->where('tier', '4×6')->firstOrFail();

        $response = $this->actingAs($client)->post('/booking', $this->bookingPayload([
            'items' => [$package->id],
        ]));

        $response->assertSessionHasErrors([
            'items.0' => 'Item katalog belum disetujui',
        ]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_checklist_is_optional(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)->post('/booking', $this->bookingPayload())
            ->assertRedirect(route('client.dashboard'));

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_the_estimate_sums_the_snapshot_prices(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);
        $item = CatalogItem::factory()->approved()->create();

        $basic = $item->packages()->where('tier', '4×6')->firstOrFail();
        $standard = $item->packages()->where('tier', '6×8')->firstOrFail();

        // The prices are pinned, so the sum below is a fact and not a
        // coincidence of the factory's default.
        $basic->update(['harga' => 1_500_000]);
        $standard->update(['harga' => 2_500_000]);

        $this->actingAs($client)->post('/booking', $this->bookingPayload([
            'items' => [$basic->id, $standard->id],
        ]))->assertRedirect(route('client.dashboard'));

        $order = Order::query()->sole();

        // The estimate is the sum of the snapshots, never the catalogue's
        // current price.
        $this->assertSame(4_000_000, $order->estimasi());
        $this->assertSame('Rp4.000.000', Rupiah::format($order->estimasi()));

        $standard->update(['harga' => 9_000_000]);

        $this->assertSame(4_000_000, $order->fresh()->estimasi());
    }

    public function test_the_submission_rolls_back_when_the_audit_write_fails(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);
        $item = CatalogItem::factory()->approved()->create();
        $basic = $item->packages()->where('tier', '4×6')->firstOrFail();

        $eventName = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the order and its line have been
        // written.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($client)->post('/booking', $this->bookingPayload([
                'items' => [$basic->id],
            ]));

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            EventFacade::forget($eventName);
        }

        // The order, its line and the audit row commit together or not at all.
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_submission_redirects_to_the_client_dashboard_with_the_order_id(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $response = $this->actingAs($client)->post('/booking', $this->bookingPayload());

        $response->assertRedirect(route('client.dashboard'));

        $order = Order::query()->sole();

        $response->assertSessionHas('order_created', $order->id);
    }

    public function test_the_booking_route_name_is_unchanged(): void
    {
        // The registration round-trip depends on it
        // (app/Http/Controllers/Auth/RegisterController.php).
        $this->assertSame(url('/booking'), route('booking'));
    }

    /**
     * The package ids the rendered checklist shows as checked.
     *
     * The checklist is a list of checkboxes, one per approved package; the
     * checked ones are the ones the form offers as chosen.
     *
     * @return list<int>
     */
    private function checkedPackages(string $html): array
    {
        preg_match_all('/<input[^>]*name="items\[\]"[^>]*>/s', $html, $tags);

        $checked = [];

        foreach ($tags[0] as $tag) {
            if (! str_contains($tag, 'checked')) {
                continue;
            }

            preg_match('/value="(\d+)"/', $tag, $value);

            $checked[] = (int) ($value[1] ?? 0);
        }

        return $checked;
    }

    /**
     * Send the current session cookie, as a browser does on every request.
     *
     * The test client never resends response cookies, so each request would
     * otherwise start a fresh session id and never read the previous
     * request's flashed failures back.
     */
    private function withSessionCookie(): static
    {
        return $this->withCookies([session()->getName() => session()->getId()]);
    }

    /**
     * A valid booking payload.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function bookingPayload(array $overrides = []): array
    {
        return array_merge([
            'jenis_acara' => 'pernikahan_lamaran',
            'tanggal_acara' => now()->addDays(3)->toDateString(),
            'lokasi' => 'Bekasi',
            'keterangan' => 'Permintaan tenda untuk acara.',
        ], $overrides);
    }
}
