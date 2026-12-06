<?php

namespace Tests\Feature\Public;

use App\Enums\OrderKind;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The consultation form (Task 31) — the gate, the form and the order it
 * writes.
 *
 * A consultation is a conversation: a topic, an optional preferred time and an
 * optional short note. It asks for no date, no location and no item, and it
 * lands in the same queue as the booking, under its own kind.
 */
class ConsultationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_sees_the_gate(): void
    {
        $response = $this->get('/consultation');

        $response->assertOk();

        // The alert, in both languages — the locale is a cookie, so the
        // English assertion renders the page in English.
        $response->assertSee('Konsultasi tersedia untuk akun Client yang terdaftar — masuk, atau daftar dulu.');
        $this->withCookie('tendaroder-locale', 'en')
            ->get('/consultation')
            ->assertSee('Consultation is for registered Client accounts — sign in, or register first.');

        // The two links, each carrying the page the visitor came from.
        $response->assertSee(route('login', ['intended' => '/consultation']), false);
        $response->assertSee(route('register', ['intended' => '/consultation']), false);

        // And the session remembers it too: the sign-in and the registration
        // both read the stored destination, so the visitor lands back here.
        $response->assertSessionHas('url.intended', '/consultation');

        // No form at all: a disabled form is a lie.
        $response->assertDontSee('<form', false);
    }

    public function test_a_guest_cannot_submit(): void
    {
        $response = $this->post('/consultation', [
            'topik' => 'Permintaan tenda untuk acara.',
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

        $response = $this->actingAs($client)->get('/consultation');

        $response->assertOk();
        $response->assertSee('<form method="POST"', false);

        // The three fields of the specification.
        $response->assertSee('name="topik"', false);
        $response->assertSee('name="preferensi_waktu"', false);
        $response->assertSee('name="keterangan"', false);

        // The account's details are rendered as text.
        $response->assertSee('client@tendaroder.test');
        $response->assertSee('081234567890');

        // And never as an input: a posted value is a value a crafted request
        // can change.
        $response->assertDontSee('value="client@tendaroder.test"', false);
        $response->assertDontSee('value="081234567890"', false);
    }

    public function test_a_signed_in_non_client_sees_the_gate_and_is_refused_on_submit(): void
    {
        $staff = User::factory()->create(['peran' => Role::Staff]);

        $response = $this->actingAs($staff)->get('/consultation');

        $response->assertOk();
        $response->assertSee(route('dashboard'), false);
        $response->assertDontSee('<form', false);

        $post = $this->actingAs($staff)->post('/consultation', [
            'topik' => 'Permintaan tenda untuk acara.',
        ]);

        $post->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_consultation_writes_an_order_of_kind_konsultasi(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)->post('/consultation', [
            'topik' => 'Permintaan tenda untuk acara pernikahan.',
            'preferensi_waktu' => 'Sabtu pagi',
            'keterangan' => 'Sekitar 200 tamu.',
        ])->assertRedirect(route('client.dashboard'));

        $order = Order::query()->sole();

        $this->assertSame(OrderKind::Konsultasi, $order->jenis);
        $this->assertSame(OrderStatus::Diajukan, $order->status);
        $this->assertSame($client->id, $order->client_id);

        // The consultation's own three facts.
        $this->assertSame('Permintaan tenda untuk acara pernikahan.', $order->topik);
        $this->assertSame('Sabtu pagi', $order->preferensi_waktu);
        $this->assertSame('Sekitar 200 tamu.', $order->keterangan);

        // A consultation asks for no date, no location and no item.
        $this->assertNull($order->jenis_acara);
        $this->assertNull($order->tanggal_acara);
        $this->assertNull($order->lokasi);
        $this->assertCount(0, $order->items);

        // Exactly one audit row, on the order itself.
        $audit = AuditLog::query()->where('entity', 'event')->where('action', 'buat')->get();

        $this->assertCount(1, $audit);
        $this->assertSame($client->id, $audit->first()->actor_id);
        $this->assertSame($order->id, $audit->first()->entity_id);
        $this->assertSame($order->id, $audit->first()->after_value['id_pesanan']);
        $this->assertSame('konsultasi', $audit->first()->after_value['jenis']);
        $this->assertSame('Diajukan', $audit->first()->after_value['status_pesanan']);
    }

    public function test_a_failed_consultation_keeps_what_the_client_typed(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        // The topic is missing, so the submit fails.
        $response = $this->actingAs($client)->post('/consultation', [
            'topik' => '',
            'preferensi_waktu' => 'Sabtu pagi',
            'keterangan' => 'Sekitar 200 tamu.',
        ]);

        // The submit comes back to the form, not to the home page.
        $response->assertRedirect(route('consultation.create'));
        $response->assertSessionHasErrors(['topik' => 'Topik wajib diisi']);

        $form = $this->withSessionCookie()->get('/consultation');

        $form->assertOk();

        // What the Client typed is still there.
        $form->assertSee('value="Sabtu pagi"', false);
        $form->assertSee('Sekitar 200 tamu.');
    }

    public function test_the_topic_is_required(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $response = $this->actingAs($client)->post('/consultation', []);

        $response->assertSessionHasErrors([
            'topik' => 'Topik wajib diisi',
        ]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        // The message, in both languages, under its own field.
        $this->withSessionCookie()->get('/consultation')
            ->assertOk()
            ->assertSeeInOrder([
                'Topik wajib diisi',
                'The topic is required',
            ]);
    }

    public function test_the_preference_and_the_short_needs_are_optional(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)->post('/consultation', [
            'topik' => 'Permintaan tenda untuk acara.',
        ])->assertRedirect(route('client.dashboard'));

        $order = Order::query()->sole();

        $this->assertSame('Permintaan tenda untuk acara.', $order->topik);
        $this->assertNull($order->preferensi_waktu);
        $this->assertNull($order->keterangan);
    }

    public function test_the_short_needs_are_capped(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $response = $this->actingAs($client)->post('/consultation', [
            'topik' => 'Permintaan tenda untuk acara.',
            'keterangan' => str_repeat('a', 2001),
        ]);

        $response->assertSessionHasErrors([
            'keterangan' => 'Keterangan maksimal 2000 karakter',
        ]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('audit_logs', 0);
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
}
