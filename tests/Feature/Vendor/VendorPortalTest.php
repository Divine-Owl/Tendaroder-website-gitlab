<?php

namespace Tests\Feature\Vendor;

use App\Enums\AccountStatus;
use App\Enums\EventVendorStatus;
use App\Enums\KonfirmasiVendor;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The vendor's own portal (`/vendor`).
 *
 * The page lists the vendor's assignments and nothing else, and its two POSTs
 * write the vendor's answer *beside* the staff/owner decision. Isolation is the
 * point: another vendor's event, need or location never appears on the page,
 * and another vendor's row never accepts an answer.
 */
class VendorPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_portal_shows_only_this_vendor_s_assignments(): void
    {
        $vendorA = $this->vendor('CV Anggun Dekorasi');
        $vendorB = $this->vendor('PT Panggung Jaya');
        $akunA = $this->account($vendorA);

        $eventA = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
        ]);
        $needA = KebutuhanEvent::factory()->create([
            'event_id' => $eventA->id,
            'nama_kebutuhan' => 'Tenda',
            'jumlah' => 10,
        ]);
        EventVendor::factory()->create([
            'event_id' => $eventA->id,
            'vendor_id' => $vendorA->id,
            'kebutuhan_event_id' => $needA->id,
        ]);

        $eventB = Event::factory()->create([
            'nama_event' => 'Rapat Tahunan Pemegang Saham',
            'tanggal_event' => '2026-11-20',
            'lokasi' => 'Surabaya',
        ]);
        $needB = KebutuhanEvent::factory()->create([
            'event_id' => $eventB->id,
            'nama_kebutuhan' => 'Panggung Utama',
            'jumlah' => 1,
        ]);
        EventVendor::factory()->create([
            'event_id' => $eventB->id,
            'vendor_id' => $vendorB->id,
            'kebutuhan_event_id' => $needB->id,
        ]);

        $response = $this->actingAs($akunA)->get(route('vendor.dashboard'));

        $response->assertOk();
        $html = $response->getContent();

        // A's own assignment is there.
        $this->assertStringContainsString('Seminar Teknologi', $html);
        $this->assertStringContainsString('Tenda', $html);

        // B's is not: not the event, not the need, not the location.
        $this->assertStringNotContainsString('Rapat Tahunan Pemegang Saham', $html);
        $this->assertStringNotContainsString('Panggung Utama', $html);
        $this->assertStringNotContainsString('Surabaya', $html);
    }

    public function test_another_vendor_s_assignment_cannot_be_answered(): void
    {
        $vendorA = $this->vendor('CV Anggun Dekorasi');
        $vendorB = $this->vendor('PT Panggung Jaya');
        $akunA = $this->account($vendorA);

        $relationB = EventVendor::factory()->create(['vendor_id' => $vendorB->id]);

        $this->actingAs($akunA)
            ->post(route('vendor.penugasan.konfirmasi', $relationB))
            ->assertForbidden();

        $this->actingAs($akunA)
            ->post(route('vendor.penugasan.tolak', $relationB), ['catatan_vendor' => 'Bentrok jadwal'])
            ->assertForbidden();

        $relationB->refresh();
        $this->assertSame(KonfirmasiVendor::Menunggu, $relationB->konfirmasi);
        $this->assertNull($relationB->catatan_vendor);
        $this->assertNull($relationB->dikonfirmasi_pada);
        $this->assertSame(0, AuditLog::query()->where('entity', 'event_vendor')->count());
    }

    public function test_confirming_writes_the_answer_and_an_audit_row(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $akun = $this->account($vendor);

        $relation = EventVendor::factory()->create([
            'vendor_id' => $vendor->id,
            'status_vendor' => EventVendorStatus::Disetujui,
        ]);

        $this->actingAs($akun)
            ->post(route('vendor.penugasan.konfirmasi', $relation))
            ->assertRedirect(route('vendor.dashboard'));

        $relation->refresh();
        $this->assertSame(KonfirmasiVendor::Tersedia, $relation->konfirmasi);
        $this->assertNotNull($relation->dikonfirmasi_pada);
        $this->assertNull($relation->catatan_vendor);

        // The staff/owner decision is untouched: the answer sits beside it.
        $this->assertSame(EventVendorStatus::Disetujui, $relation->status_vendor);

        $log = AuditLog::query()->where('entity', 'event_vendor')->sole();
        $this->assertSame('ubah', $log->action);
        $this->assertSame($relation->id, $log->entity_id);
        $this->assertSame($akun->id, $log->actor_id);
        $this->assertSame(KonfirmasiVendor::Tersedia->value, $log->after_value['konfirmasi']);
    }

    public function test_declining_without_a_note_is_refused(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $akun = $this->account($vendor);

        $relation = EventVendor::factory()->create(['vendor_id' => $vendor->id]);

        $this->actingAs($akun)
            ->post(route('vendor.penugasan.tolak', $relation))
            ->assertSessionHasErrors('catatan_vendor');

        $relation->refresh();
        $this->assertSame(KonfirmasiVendor::Menunggu, $relation->konfirmasi);
        $this->assertNull($relation->dikonfirmasi_pada);
        $this->assertSame(0, AuditLog::query()->where('entity', 'event_vendor')->count());
    }

    public function test_a_note_longer_than_500_characters_is_refused(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $akun = $this->account($vendor);

        $relation = EventVendor::factory()->create(['vendor_id' => $vendor->id]);

        $this->actingAs($akun)
            ->post(route('vendor.penugasan.tolak', $relation), ['catatan_vendor' => str_repeat('a', 501)])
            ->assertSessionHasErrors('catatan_vendor');

        $this->assertSame(KonfirmasiVendor::Menunggu, $relation->fresh()->konfirmasi);
    }

    public function test_declining_with_a_note_stores_it(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $akun = $this->account($vendor);

        $relation = EventVendor::factory()->create(['vendor_id' => $vendor->id]);

        $this->actingAs($akun)
            ->post(route('vendor.penugasan.tolak', $relation), ['catatan_vendor' => 'Tenda sedang dipakai di luar kota'])
            ->assertRedirect(route('vendor.dashboard'));

        $relation->refresh();
        $this->assertSame(KonfirmasiVendor::TidakTersedia, $relation->konfirmasi);
        $this->assertSame('Tenda sedang dipakai di luar kota', $relation->catatan_vendor);
        $this->assertNotNull($relation->dikonfirmasi_pada);
        $this->assertSame(1, AuditLog::query()->where('entity', 'event_vendor')->count());
    }

    public function test_the_new_badge_shows_once_and_is_gone_on_the_next_load(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $akun = $this->account($vendor);

        $relation = EventVendor::factory()->create(['vendor_id' => $vendor->id]);
        $this->assertNull($relation->vendor_seen_at);

        $first = $this->actingAs($akun)->get(route('vendor.dashboard'));
        $first->assertOk();
        $this->assertStringContainsString('Baru', $first->getContent());

        // The GET stamped the row, so the badge is a one-load signal.
        $this->assertNotNull($relation->fresh()->vendor_seen_at);

        $second = $this->actingAs($akun)->get(route('vendor.dashboard'));
        $second->assertOk();
        $this->assertStringNotContainsString('Baru', $second->getContent());
    }

    public function test_an_account_that_is_not_a_vendor_is_refused(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->actingAs($manager)->get(route('vendor.dashboard'))->assertForbidden();
    }

    public function test_a_vendor_account_without_a_vendor_record_is_refused(): void
    {
        $akun = User::factory()->create(['peran' => Role::Vendor, 'vendor_id' => null]);

        $this->actingAs($akun)->get(route('vendor.dashboard'))->assertForbidden();
    }

    public function test_tabs_filter_assignments_by_the_vendor_s_answer(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $akun = $this->account($vendor);

        $make = function (string $nama, KonfirmasiVendor $answer) use ($vendor): void {
            $event = Event::factory()->create([
                'nama_event' => $nama,
                'tanggal_event' => '2026-11-12',
            ]);
            $need = KebutuhanEvent::factory()->create([
                'event_id' => $event->id,
                'nama_kebutuhan' => $nama.' Need',
            ]);
            EventVendor::factory()->create([
                'event_id' => $event->id,
                'vendor_id' => $vendor->id,
                'kebutuhan_event_id' => $need->id,
                'konfirmasi' => $answer,
            ]);
        };

        $make('Gelar Karya', KonfirmasiVendor::Menunggu);
        $make('Festival Cahaya', KonfirmasiVendor::Tersedia);
        $make('Konser Akbar', KonfirmasiVendor::TidakTersedia);

        $root = route('vendor.dashboard');

        // All shows every assignment.
        $all = (string) $this->actingAs($akun)->get($root)->assertOk()->getContent();
        foreach (['Gelar Karya', 'Festival Cahaya', 'Konser Akbar'] as $nama) {
            $this->assertStringContainsString($nama, $all);
        }

        // Pending shows only the unanswered (menunggu) rows.
        $pending = (string) $this->actingAs($akun)->get($root.'?tab=pending')->assertOk()->getContent();
        $this->assertStringContainsString('Gelar Karya', $pending);
        $this->assertStringNotContainsString('Festival Cahaya', $pending);
        $this->assertStringNotContainsString('Konser Akbar', $pending);

        // Available shows only the tersedia rows.
        $available = (string) $this->actingAs($akun)->get($root.'?tab=available')->assertOk()->getContent();
        $this->assertStringContainsString('Festival Cahaya', $available);
        $this->assertStringNotContainsString('Gelar Karya', $available);
        $this->assertStringNotContainsString('Konser Akbar', $available);

        // Unavailable shows only the tidak-tersedia rows.
        $unavailable = (string) $this->actingAs($akun)->get($root.'?tab=unavailable')->assertOk()->getContent();
        $this->assertStringContainsString('Konser Akbar', $unavailable);
        $this->assertStringNotContainsString('Gelar Karya', $unavailable);
        $this->assertStringNotContainsString('Festival Cahaya', $unavailable);

        // An unknown tab falls back to All.
        $unknown = (string) $this->actingAs($akun)->get($root.'?tab=bogus')->assertOk()->getContent();
        foreach (['Gelar Karya', 'Festival Cahaya', 'Konser Akbar'] as $nama) {
            $this->assertStringContainsString($nama, $unknown);
        }
    }

    public function test_search_matches_event_name_lokasi_and_alamat_and_composes_with_tab(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $akun = $this->account($vendor);

        $eventA = Event::factory()->create([
            'nama_event' => 'Band Expo',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'alamat' => null,
            'jam_mulai' => '09:00',
            'deskripsi' => 'Deskripsi Band Expo',
        ]);
        $needA = KebutuhanEvent::factory()->create(['event_id' => $eventA->id, 'nama_kebutuhan' => 'Sound System']);
        EventVendor::factory()->create([
            'event_id' => $eventA->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $needA->id,
            'konfirmasi' => KonfirmasiVendor::Menunggu,
        ]);

        $eventB = Event::factory()->create([
            'nama_event' => 'Pameran Dagang',
            'tanggal_event' => '2026-11-20',
            'lokasi' => 'Jakarta',
            'alamat' => 'Jl Sudirman 99',
            'jam_mulai' => '10:30',
            'deskripsi' => 'Deskripsi Pameran',
        ]);
        $needB = KebutuhanEvent::factory()->create(['event_id' => $eventB->id, 'nama_kebutuhan' => 'Tenda VIP']);
        EventVendor::factory()->create([
            'event_id' => $eventB->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $needB->id,
            'konfirmasi' => KonfirmasiVendor::Tersedia,
        ]);

        $eventC = Event::factory()->create([
            'nama_event' => 'Festival Kuliner',
            'tanggal_event' => '2026-11-25',
            'lokasi' => 'Bandung',
            'alamat' => 'Jl Asia Afrika 1',
            'jam_mulai' => null,
            'deskripsi' => 'Deskripsi Kuliner',
        ]);
        $needC = KebutuhanEvent::factory()->create(['event_id' => $eventC->id, 'nama_kebutuhan' => 'Meja']);
        EventVendor::factory()->create([
            'event_id' => $eventC->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $needC->id,
            'konfirmasi' => KonfirmasiVendor::TidakTersedia,
        ]);

        $root = route('vendor.dashboard');

        // Matches the event name.
        $html = (string) $this->actingAs($akun)->get($root.'?cari=Pameran')->assertOk()->getContent();
        $this->assertStringContainsString('Pameran Dagang', $html);
        $this->assertStringNotContainsString('Band Expo', $html);
        $this->assertStringNotContainsString('Festival Kuliner', $html);

        // Matches lokasi, case-insensitively.
        $html = (string) $this->actingAs($akun)->get($root.'?cari=bandung')->assertOk()->getContent();
        $this->assertStringContainsString('Band Expo', $html);
        $this->assertStringContainsString('Festival Kuliner', $html);
        $this->assertStringNotContainsString('Pameran Dagang', $html);

        // Matches alamat.
        $html = (string) $this->actingAs($akun)->get($root.'?cari=Sudirman')->assertOk()->getContent();
        $this->assertStringContainsString('Pameran Dagang', $html);
        $this->assertStringNotContainsString('Band Expo', $html);
        $this->assertStringNotContainsString('Festival Kuliner', $html);

        // An empty term filters nothing.
        $html = (string) $this->actingAs($akun)->get($root.'?cari=')->assertOk()->getContent();
        foreach (['Band Expo', 'Pameran Dagang', 'Festival Kuliner'] as $nama) {
            $this->assertStringContainsString($nama, $html);
        }

        // The search composes with the tab filter.
        $html = (string) $this->actingAs($akun)->get($root.'?tab=available&cari=Sudirman')->assertOk()->getContent();
        $this->assertStringContainsString('Pameran Dagang', $html);
        $this->assertStringNotContainsString('Band Expo', $html);
        $this->assertStringNotContainsString('Festival Kuliner', $html);

        $html = (string) $this->actingAs($akun)->get($root.'?tab=unavailable&cari=bandung')->assertOk()->getContent();
        $this->assertStringContainsString('Festival Kuliner', $html);
        $this->assertStringNotContainsString('Band Expo', $html);
        $this->assertStringNotContainsString('Pameran Dagang', $html);
    }

    public function test_the_empty_state_distinguishes_no_assignments_from_no_search_results(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $akun = $this->account($vendor);

        $plain = (string) $this->actingAs($akun)->get(route('vendor.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('Belum ada penugasan untuk Anda.', $plain);
        $this->assertStringNotContainsString('Tidak ada hasil untuk pencarian.', $plain);

        $searched = (string) $this->actingAs($akun)->get(route('vendor.dashboard', ['cari' => 'tidak-ada']))->assertOk()->getContent();
        $this->assertStringContainsString('Tidak ada hasil untuk pencarian.', $searched);
        $this->assertStringNotContainsString('Belum ada penugasan untuk Anda.', $searched);
    }

    public function test_the_accordion_details_contains_the_brief_description_and_the_needs(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $akun = $this->account($vendor);

        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'alamat' => 'Jl Dipatiukur 1',
            'jam_mulai' => '08:30',
            'deskripsi' => 'Deskripsi rahasia seminar.',
        ]);
        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'LCD Proyektor',
            'jumlah' => 3,
        ]);
        EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $html = (string) $this->actingAs($akun)->get(route('vendor.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('<details', $html);
        $this->assertStringContainsString('<summary', $html);

        // The collapsed brief: title, date, time and the address.
        $this->assertStringContainsString('Seminar Teknologi', $html);
        $this->assertStringContainsString('2026-11-12', $html);
        $this->assertStringContainsString('08:30', $html);
        $this->assertStringContainsString('Jl Dipatiukur 1', $html);

        // The body: the description and the needs.
        $this->assertStringContainsString('Deskripsi rahasia seminar.', $html);
        $this->assertStringContainsString('LCD Proyektor', $html);
    }

    private function vendor(string $name): Vendor
    {
        return Vendor::factory()->create(['nama_vendor' => $name]);
    }

    private function account(Vendor $vendor): User
    {
        return User::factory()->create([
            'peran' => Role::Vendor,
            'vendor_id' => $vendor->id,
            'status' => AccountStatus::Aktif,
        ]);
    }
}
