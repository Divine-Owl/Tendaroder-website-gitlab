<?php

namespace Tests\Feature\Vendor;

use App\Enums\KonfirmasiVendor;
use App\Enums\Role;
use App\Models\CatalogItem;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Web Manager's read of the vendor portal (`/vendor` and `/vendor/items`).
 *
 * The portal is the vendor's own screen, and the Web Manager holds no vendor
 * record — so it reads the **representative vendor** (the lowest id) in the
 * house's redacted review mode: the names become deterministic labels, the
 * money becomes `Rp ••••••`, and the counts, statuses and dates stay, because
 * the shape of the screen is what a UI review reads.
 *
 * The read is a read. The portal's POSTs — answering an assignment, filing an
 * item — stay closed to that role, because the Web Manager reads operational
 * data and never writes it (concept/02-roles-permissions.md, key rule 6).
 */
class VendorReviewModeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The distinctive strings the seed uses — none may reach a review screen.
     *
     * @var list<string>
     */
    private const SECRETS = [
        'CV Sangat Rahasia',
        'Rahasia Klien PT Alpha',
        'Tenda Rahasia',
        'Bekasi Rahasia',
        'Item Sangat Rahasia',
        'Kategori Rahasia',
        'Catatan Rahasia',
        'Alamat Rahasia Jl Merdeka',
        'Rahasia',
    ];

    public function test_a_web_manager_opens_the_portal_in_review_mode(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $response = $this->actingAs($webManager)->get(route('vendor.dashboard'));

        $response->assertOk();

        $html = (string) $response->getContent();

        $response->assertSee('data-review-banner', false);
        $response->assertSee('Mode tinjauan — data disamarkan untuk analisis UI/UX.');
        $response->assertSee('Review mode — data is redacted for UI/UX analysis.');

        // The screen says what it is: a preview, not the vendor's own page.
        $response->assertSee('Pratinjau portal vendor');
    }

    public function test_no_name_reaches_the_review_screen(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        foreach (['/vendor', '/vendor/items'] as $path) {
            $html = (string) $this->actingAs($webManager)->get($path)->assertOk()->getContent();

            foreach (self::SECRETS as $secret) {
                $this->assertStringNotContainsString(
                    $secret,
                    $html,
                    "[{$secret}] leaked into {$path} — the string is in the HTML, not hidden by CSS.",
                );
            }
        }
    }

    public function test_no_amount_reaches_the_review_screen(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $html = (string) $this->actingAs($webManager)->get('/vendor/items')->assertOk()->getContent();

        // No `Rp` followed by a digit: the masked form is `Rp ••••••`, so any
        // real figure is one that reached the page.
        $this->assertSame(0, preg_match('/Rp[0-9-]/', $html), 'A real amount reached the item list.');
        $this->assertStringContainsString('Rp ••••••', $html, 'The item list does not print the masked amount.');
    }

    public function test_the_deterministic_labels_carry_the_shape(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $portal = (string) $this->actingAs($webManager)->get('/vendor')->assertOk()->getContent();
        $items = (string) $this->actingAs($webManager)->get('/vendor/items')->assertOk()->getContent();

        // The labels replace the names, and the shape of the screen survives.
        $this->assertStringContainsString('Event A', $portal);
        $this->assertStringContainsString('Need A', $portal);
        $this->assertStringContainsString('Item A', $items);

        // The counts, the statuses and the dates stay: they name nobody.
        $this->assertStringContainsString('Menunggu Persetujuan', $portal);
        $this->assertStringContainsString('2026-11-12', $portal);
    }

    public function test_the_portal_carries_no_answer_button_in_review_mode(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $html = (string) $this->actingAs($webManager)->get('/vendor')->assertOk()->getContent();

        // The portal's answer forms are not rendered at all — a hidden button
        // would still be a button, and the read must never offer the write.
        $this->assertStringNotContainsString('/vendor/penugasan/', $html);
        $this->assertStringNotContainsString('catatan_vendor', $html);
    }

    public function test_the_review_cannot_answer_an_assignment(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $relation = EventVendor::query()->firstOrFail();

        $this->actingAs($webManager)
            ->post(route('vendor.penugasan.konfirmasi', $relation))
            ->assertForbidden();

        $this->actingAs($webManager)
            ->post(route('vendor.penugasan.tolak', $relation), ['catatan_vendor' => 'Bentrok jadwal'])
            ->assertForbidden();

        $relation->refresh();
        // The column's default is `Menunggu` — "not answered yet" — and the
        // review left it exactly there.
        $this->assertSame(KonfirmasiVendor::Menunggu, $relation->konfirmasi, 'The review answered an assignment.');
        // The seeded note is untouched: the review wrote nothing over it.
        $this->assertSame('Catatan Rahasia', $relation->catatan_vendor);
        $this->assertNull($relation->dikonfirmasi_pada);
    }

    public function test_the_review_cannot_file_or_edit_an_item(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $item = CatalogItem::query()->whereNotNull('vendor_id')->firstOrFail();

        $this->actingAs($webManager)->get(route('vendor.items.create'))->assertForbidden();
        $this->actingAs($webManager)->post(route('vendor.items.create'), [])->assertForbidden();
        $this->actingAs($webManager)->get(route('vendor.items.edit', $item))->assertForbidden();
        $this->actingAs($webManager)->post(route('vendor.items.update', $item), [])->assertForbidden();
        $this->actingAs($webManager)->post(route('vendor.items.destroy', $item))->assertForbidden();

        $this->assertNull($item->fresh()->deleted_at, 'The review deactivated an item.');
    }

    public function test_the_review_reads_the_lowest_id_vendor(): void
    {
        $this->seedRegister();

        // A second vendor, created later: never the representative, so never
        // read.
        $second = Vendor::factory()->create(['nama_vendor' => 'CV Vendor Kedua']);
        $item = CatalogItem::factory()->approved()->ownedBy($second)->create([
            'nama' => 'Item Vendor Kedua',
        ]);

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $html = (string) $this->actingAs($webManager)->get('/vendor/items')->assertOk()->getContent();

        $this->assertStringContainsString('Item A', $html);
        $this->assertStringNotContainsString('Item Vendor Kedua', $html);
        $this->assertStringNotContainsString('CV Vendor Kedua', $html);
        $this->assertStringNotContainsString('Item B', $html);
    }

    public function test_the_review_never_marks_the_vendor_s_rows_as_seen(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $relation = EventVendor::query()->firstOrFail();
        $this->assertNull($relation->vendor_seen_at);

        $this->actingAs($webManager)->get('/vendor')->assertOk();

        $this->assertNull(
            $relation->fresh()->vendor_seen_at,
            'The review read marked the vendor\'s rows as seen.',
        );
    }

    public function test_the_review_renders_the_empty_state_with_no_vendor(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $html = (string) $this->actingAs($webManager)->get('/vendor')->assertOk()->getContent();

        $this->assertStringContainsString('data-review-banner', $html);
        $this->assertStringContainsString('Belum ada penugasan untuk Anda.', $html);
    }

    public function test_the_review_redacts_the_event_address_and_description(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $html = (string) $this->actingAs($webManager)->get('/vendor')->assertOk()->getContent();

        $this->assertStringNotContainsString('Alamat Rahasia Jl Merdeka', $html);
        $this->assertStringNotContainsString('Deskripsi rahasia event.', $html);
        $this->assertStringContainsString('Alamat A', $html, 'The redacted address label is missing.');
        $this->assertStringContainsString('Deskripsi A', $html, 'The redacted description label is missing.');
    }

    public function test_the_review_still_shows_the_banner_and_no_answer_forms_with_filters(): void
    {
        $this->seedRegister();

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $html = (string) $this->actingAs($webManager)->get('/vendor')->assertOk()->getContent();

        // The banner and the accordion shape stay.
        $this->assertStringContainsString('data-review-banner', $html);
        $this->assertStringContainsString('<details', $html);
        $this->assertStringContainsString('<summary', $html);

        // The filter controls render, but no answer form may.
        $this->assertStringContainsString('name="cari"', $html);
        $this->assertStringNotContainsString('/vendor/penugasan/', $html);
        $this->assertStringNotContainsString('catatan_vendor', $html);
    }

    public function test_a_real_vendor_still_sees_its_own_rows_unredacted(): void
    {
        $this->seedRegister();

        $vendor = Vendor::query()->orderBy('id')->firstOrFail();

        $account = User::factory()->create([
            'peran' => Role::Vendor,
            'vendor_id' => $vendor->id,
        ]);

        $html = (string) $this->actingAs($account)->get('/vendor')->assertOk()->getContent();

        $this->assertStringContainsString('Rahasia Klien PT Alpha', $html);
        $this->assertStringContainsString('Tenda Rahasia', $html);
        $this->assertStringNotContainsString('data-review-banner', $html, 'The vendor was put in review mode.');

        // The vendor's own answer buttons are still there — the route's URL,
        // not its name: a route name never reaches the HTML.
        $this->assertStringContainsString('/vendor/penugasan/', $html);
        $this->assertStringNotContainsString('data-review-banner', $html);
    }

    public function test_the_other_roles_are_untouched(): void
    {
        $this->seedRegister();

        // A Manager is not the Web Manager: no review mode, and still refused.
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $this->actingAs($manager)->get('/vendor')->assertForbidden();

        // A Client is refused too.
        $client = User::factory()->create(['peran' => Role::Client]);
        $this->actingAs($client)->get('/vendor')->assertForbidden();

        // A guest is sent to the sign-in screen. The session is dropped
        // first: `actingAs` persists the account, so a plain request would
        // still be the client.
        auth()->logout();

        $this->get('/vendor')->assertRedirect(route('login'));
    }

    public function test_the_admin_screen_links_the_vendor_portal(): void
    {
        User::factory()->create(['peran' => Role::WebManager]);

        $webManager = User::query()->where('peran', Role::WebManager)->sole();

        $html = (string) $this->actingAs($webManager)->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('Portal vendor', $html);
        $this->assertStringContainsString(route('vendor.dashboard'), $html);
    }

    /**
     * The representative vendor, carrying the distinctive names every
     * assertion above searches for.
     */
    private function seedRegister(): Vendor
    {
        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Sangat Rahasia',
            'jenis_vendor' => 'Tenda',
        ]);

        $event = Event::factory()->create([
            'nama_event' => 'Rahasia Klien PT Alpha',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bekasi Rahasia',
            'alamat' => 'Alamat Rahasia Jl Merdeka',
            'jam_mulai' => '09:00',
            'deskripsi' => 'Deskripsi rahasia event.',
        ]);

        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Tenda Rahasia',
            'jumlah' => 10,
        ]);

        EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
            'catatan_vendor' => 'Catatan Rahasia',
        ]);

        CatalogItem::factory()->approved()->ownedBy($vendor)->single(2_500_000)->create([
            'nama' => 'Item Sangat Rahasia',
        ]);

        return $vendor;
    }
}
