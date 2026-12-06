<?php

namespace Tests\Feature\Vendor;

use App\Enums\Module;
use App\Enums\Role;
use App\Enums\VendorStatus;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The vendor detail screen — the six facts, the status chip and the edit action
 * (concept/06-vendor-management.md:30-32, concept/pages/vendor-management.md:22-28).
 *
 * The detail is a read screen: every account that may read the vendor module
 * sees the six facts, and a read-only account (the Owner) sees no write
 * control at all. The event-link section lists the events the vendor serves,
 * and it names each event as text: the detail is reachable without Event
 * read, so a link to the event would answer 403.
 */
class VendorDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_detail_shows_the_vendor_information(): void
    {
        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'alamat' => 'Jl. Merdeka 1',
            'kontak' => '081200000001',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        $response = $this->actingAs($this->manager())->get(route('vendors.show', $vendor));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The screen's own name, in the active language.
        $this->assertStringContainsString('Detail Vendor', $html, 'The detail does not name the screen in Indonesian.');

        // The six facts.
        $this->assertStringContainsString('CV Anggun Dekorasi', $html, 'The detail lost the vendor name.');
        $this->assertStringContainsString('Dekorasi', $html, 'The detail lost the service type.');
        $this->assertStringContainsString('Jl. Merdeka 1', $html, 'The detail lost the address.');
        $this->assertStringContainsString('081200000001', $html, 'The detail lost the contact.');

        // The chip always carries its text: colour is never the only signal.
        $this->assertMatchesRegularExpression(
            '/<span[^>]*border-hairline[^>]*>\s*Aktif\s*<\/span>/',
            $html,
            'The detail does not render the status chip with its text.',
        );

        // The back link is present.
        $this->assertStringContainsString('Kembali ke daftar', $html, 'The detail has no back link in Indonesian.');
    }

    public function test_the_detail_offers_the_edit_action_with_write_access(): void
    {
        $vendor = Vendor::factory()->create();

        $response = $this->actingAs($this->manager())->get(route('vendors.show', $vendor));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertTrue(
            str_contains($html, 'href="'.route('vendors.edit', $vendor).'"'),
            'The detail does not link to the edit screen.',
        );
    }

    public function test_the_owner_can_see_the_detail_without_write_controls(): void
    {
        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'alamat' => 'Jl. Merdeka 1',
            'kontak' => '081200000001',
        ]);

        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->get(route('vendors.show', $vendor));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The Owner can read the vendor.
        $this->assertStringContainsString('CV Anggun Dekorasi', $html, 'The Owner cannot see the vendor.');

        // No write control exists on the screen it may only read.
        $this->assertFalse(
            str_contains($html, route('vendors.edit', $vendor)),
            'The Owner\'s detail links to the edit screen.',
        );
    }

    public function test_a_read_only_role_can_see_a_nonaktif_vendor(): void
    {
        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Anggun Dekorasi',
            'status_vendor' => VendorStatus::Nonaktif,
        ]);

        $response = $this->actingAs($this->manager())->get(route('vendors.show', $vendor));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The inactive vendor is still readable.
        $this->assertStringContainsString('CV Anggun Dekorasi', $html, 'The inactive vendor is not readable.');
        $this->assertMatchesRegularExpression(
            '/<span[^>]*text-rust[^>]*>\s*Nonaktif\s*<\/span>/',
            $html,
            'The inactive chip does not carry the rust colour and its status text together.',
        );
    }

    public function test_a_client_is_refused(): void
    {
        $vendor = Vendor::factory()->create();

        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)
            ->get(route('vendors.show', $vendor))
            ->assertForbidden();
    }

    public function test_a_staff_member_without_the_vendor_module_is_refused(): void
    {
        $vendor = Vendor::factory()->create();

        // The account holds another module's grant, so the refusal is about the
        // vendor module and not about Staff accounts in general.
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => true],
            ],
        ]);

        $this->actingAs($staff)
            ->get(route('vendors.show', $vendor))
            ->assertForbidden();
    }

    public function test_a_deleted_vendor_s_detail_is_not_found(): void
    {
        $vendor = Vendor::factory()->create();

        $this->actingAs($this->manager())->post(route('vendors.destroy', $vendor))->assertRedirect(route('vendors.index'));

        // The deleted vendor does not come back through its URL.
        $this->actingAs($this->manager())->get(route('vendors.show', $vendor))->assertNotFound();
    }

    public function test_the_detail_lists_the_events_the_vendor_serves(): void
    {
        $vendor = Vendor::factory()->create(['nama_vendor' => 'CV Anggun Dekorasi']);

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Tenda',
        ]);

        EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        // A deactivated relation is not a relation any more: the section
        // lists the live ones, so its event must not render.
        $otherEvent = Event::factory()->create(['nama_event' => 'Rapat Tahunan']);
        $otherNeed = KebutuhanEvent::factory()->create([
            'event_id' => $otherEvent->id,
            'nama_kebutuhan' => 'Panggung',
        ]);

        $deactivated = EventVendor::factory()->create([
            'event_id' => $otherEvent->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $otherNeed->id,
        ]);
        $deactivated->delete();

        $response = $this->actingAs($this->manager())->get(route('vendors.show', $vendor));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Seminar Teknologi', $html, 'The detail does not name the event the vendor serves.');
        $this->assertStringContainsString('Tenda', $html, 'The detail does not name the need the vendor serves.');
        $this->assertStringContainsString('Menunggu Persetujuan', $html, 'The detail does not render the relation\'s status text.');

        $this->assertStringNotContainsString('Rapat Tahunan', $html, 'The detail lists a deactivated relation.');
        $this->assertStringNotContainsString('Panggung', $html, 'The detail lists a deactivated relation\'s need.');
    }

    public function test_the_detail_says_when_the_vendor_is_linked_to_nothing(): void
    {
        $vendor = Vendor::factory()->create(['nama_vendor' => 'CV Anggun Dekorasi']);

        $response = $this->actingAs($this->manager())->get(route('vendors.show', $vendor));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Vendor ini belum terhubung ke event mana pun.', $html, 'The detail has no Indonesian empty state.');
        $this->assertStringNotContainsString('<table', $html, 'The empty section rendered a table.');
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
     * The response body with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
    }
}
