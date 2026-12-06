<?php

namespace Tests\Feature\Manager;

use App\Enums\EventVendorStatus;
use App\Enums\KonfirmasiVendor;
use App\Enums\Role;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Manager's order-confirmation screen (`/manager/assignments`).
 *
 * The Manager-side parity of the vendor portal's assignment UI (owner decision
 * 2026-11-09): the same tabs, search and accordion, across every vendor. It is
 * a read-only monitor — the gate is the vendor module's read, and there is no
 * confirm/decline form, because the vendor's answer is the vendor's and the
 * staff/owner decision is the Owner's.
 */
class AssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_sees_assignments_across_vendors(): void
    {
        $manager = $this->manager();

        $vendorA = Vendor::factory()->create(['nama_vendor' => 'CV Anggun Dekorasi']);
        $vendorB = Vendor::factory()->create(['nama_vendor' => 'PT Panggung Jaya']);

        $eventA = $this->event('Seminar Teknologi', 'Bandung', 'Jl. Merdeka No.1');
        $this->assignment($eventA, $vendorA, 'Tenda', 10);

        $eventB = $this->event('Rapat Tahunan Pemegang Saham', 'Surabaya', 'Jl. Pemuda No.2');
        $this->assignment($eventB, $vendorB, 'Panggung Utama', 1);

        $response = $this->actingAs($manager)->get(route('manager.assignments.index'));

        $response->assertOk();
        $html = $response->getContent();

        // Both vendors' rows are on the screen: the events, the needs, the
        // supplying vendors — across vendors.
        $this->assertStringContainsString('Seminar Teknologi', $html);
        $this->assertStringContainsString('Tenda', $html);
        $this->assertStringContainsString('CV Anggun Dekorasi', $html);
        $this->assertStringContainsString('Rapat Tahunan Pemegang Saham', $html);
        $this->assertStringContainsString('Panggung Utama', $html);
        $this->assertStringContainsString('PT Panggung Jaya', $html);
    }

    public function test_tabs_filter_by_the_vendor_answer(): void
    {
        $manager = $this->manager();

        $vendor = Vendor::factory()->create();

        $pendingEvent = $this->event('Event Menunggu', 'Bandung', 'Jl. A');
        $this->assignment($pendingEvent, $vendor, 'Tenda', 1);

        $availableEvent = $this->event('Event Tersedia', 'Bandung', 'Jl. B');
        $this->assignment($availableEvent, $vendor, 'Panggung', 1, KonfirmasiVendor::Tersedia);

        $unavailableEvent = $this->event('Event Tidak Tersedia', 'Bandung', 'Jl. C');
        $this->assignment($unavailableEvent, $vendor, 'Kursi', 20, KonfirmasiVendor::TidakTersedia);

        // Pending = Menunggu (and null answers, the unanswered default).
        $pending = $this->actingAs($manager)->get(route('manager.assignments.index', ['tab' => 'pending']));
        $pending->assertOk();
        $this->assertStringContainsString('Event Menunggu', $pending->getContent());
        $this->assertStringNotContainsString('Event Tersedia', $pending->getContent());
        $this->assertStringNotContainsString('Event Tidak Tersedia', $pending->getContent());

        // Available = Tersedia.
        $available = $this->actingAs($manager)->get(route('manager.assignments.index', ['tab' => 'available']));
        $available->assertOk();
        $this->assertStringContainsString('Event Tersedia', $available->getContent());
        $this->assertStringNotContainsString('Event Menunggu', $available->getContent());
        $this->assertStringNotContainsString('Event Tidak Tersedia', $available->getContent());

        // Unavailable = Tidak Tersedia.
        $unavailable = $this->actingAs($manager)->get(route('manager.assignments.index', ['tab' => 'unavailable']));
        $unavailable->assertOk();
        $this->assertStringContainsString('Event Tidak Tersedia', $unavailable->getContent());
        $this->assertStringNotContainsString('Event Menunggu', $unavailable->getContent());
        $this->assertStringNotContainsString('Event Tersedia', $unavailable->getContent());

        // An unknown tab falls back to All.
        $all = $this->actingAs($manager)->get(route('manager.assignments.index', ['tab' => 'wat']));
        $all->assertOk();
        $this->assertStringContainsString('Event Menunggu', $all->getContent());
        $this->assertStringContainsString('Event Tersedia', $all->getContent());
        $this->assertStringContainsString('Event Tidak Tersedia', $all->getContent());
    }

    public function test_search_matches_event_name_location_and_vendor_and_composes_with_tabs(): void
    {
        $manager = $this->manager();

        $vendor = Vendor::factory()->create(['nama_vendor' => 'CV Istimewa Event']);

        $event = $this->event('Festival Musik', 'Surabaya', 'Jl. Tunjungan No.10');
        $this->assignment($event, $vendor, 'Panggung', 1, KonfirmasiVendor::Tersedia);

        $other = $this->event('Pernikahan Amalia', 'Bandung', 'Jl. Asia Afrika');
        $this->assignment($other, $vendor, 'Tenda', 5);

        // By event name.
        $byName = $this->actingAs($manager)->get(route('manager.assignments.index', ['q' => 'Festival']));
        $byName->assertOk();
        $this->assertStringContainsString('Festival Musik', $byName->getContent());
        $this->assertStringNotContainsString('Pernikahan Amalia', $byName->getContent());

        // By `lokasi` (the fallback location).
        $byLokasi = $this->actingAs($manager)->get(route('manager.assignments.index', ['q' => 'Surabaya']));
        $byLokasi->assertOk();
        $this->assertStringContainsString('Festival Musik', $byLokasi->getContent());

        // By `alamat` (the preferred location).
        $byAlamat = $this->actingAs($manager)->get(route('manager.assignments.index', ['q' => 'Tunjungan']));
        $byAlamat->assertOk();
        $this->assertStringContainsString('Festival Musik', $byAlamat->getContent());

        // By vendor name.
        $byVendor = $this->actingAs($manager)->get(route('manager.assignments.index', ['q' => 'Istimewa']));
        $byVendor->assertOk();
        $this->assertStringContainsString('Festival Musik', $byVendor->getContent());
        $this->assertStringContainsString('Pernikahan Amalia', $byVendor->getContent());

        // The search composes with the tab: only the Tersedia row matches.
        $composed = $this->actingAs($manager)->get(route('manager.assignments.index', ['q' => 'Istimewa', 'tab' => 'available']));
        $composed->assertOk();
        $this->assertStringContainsString('Festival Musik', $composed->getContent());
        $this->assertStringNotContainsString('Pernikahan Amalia', $composed->getContent());
    }

    public function test_an_account_without_vendor_module_read_is_refused(): void
    {
        $staff = User::factory()->create(['peran' => Role::Staff]);
        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($staff)->get(route('manager.assignments.index'))->assertForbidden();
        $this->actingAs($client)->get(route('manager.assignments.index'))->assertForbidden();
    }

    public function test_the_accordion_reveals_the_event_description(): void
    {
        $manager = $this->manager();
        $vendor = Vendor::factory()->create();

        $event = $this->event('Seminar Teknologi', 'Bandung', 'Jl. Merdeka', 'Deskripsi lengkap event ini.');
        $this->assignment($event, $vendor, 'Tenda', 10);

        $response = $this->actingAs($manager)->get(route('manager.assignments.index'));

        $response->assertOk();
        $this->assertStringContainsString('Deskripsi lengkap event ini.', $response->getContent());
    }

    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    private function event(string $nama, string $lokasi, string $alamat, ?string $deskripsi = null): Event
    {
        return Event::factory()->create([
            'nama_event' => $nama,
            'tanggal_event' => '2026-11-20',
            'lokasi' => $lokasi,
            'alamat' => $alamat,
            'jam_mulai' => '09:00',
            'deskripsi' => $deskripsi,
        ]);
    }

    private function assignment(
        Event $event,
        Vendor $vendor,
        string $needName,
        int $quantity,
        ?KonfirmasiVendor $konfirmasi = null,
    ): EventVendor {
        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => $needName,
            'jumlah' => $quantity,
        ]);

        return EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
            'status_vendor' => EventVendorStatus::Disetujui,
            'konfirmasi' => $konfirmasi,
        ]);
    }
}
