<?php

namespace Tests\Feature\Seeders;

use App\Enums\Role;
use App\Models\Event;
use App\Models\User;
use Database\Seeders\DemoOperationalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The operational seeder's legacy-email reconciliation.
 *
 * DemoSeeder's guard accepts the old or the new owner email so a
 * pre-migration database is not seeded twice; the operational seeder must
 * reconcile the same legacy addresses instead of inserting a second Owner
 * (final review finding, 2026-11-06).
 */
class DemoOperationalSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_operational_seeder_renames_legacy_principal_emails(): void
    {
        $owner = User::factory()->create([
            'peran' => Role::Owner,
            'email' => 'owner@tendaroder.test',
        ]);
        $manager = User::factory()->create([
            'peran' => Role::Manager,
            'email' => 'manager@tendaroder.test',
        ]);
        $webManager = User::factory()->create([
            'peran' => Role::WebManager,
            'email' => 'webmanager@tendaroder.test',
        ]);

        (new DemoOperationalSeeder)->reconcileLegacyEmails();

        $this->assertSame('owner@tendaroderindonesia.my.id', $owner->refresh()->email);
        $this->assertSame('manager@tendaroderindonesia.my.id', $manager->refresh()->email);
        $this->assertSame('developer@tendaroderindonesia.my.id', $webManager->refresh()->email);

        // One row per role — the legacy rows were renamed, not duplicated.
        $this->assertSame(1, User::query()->where('peran', Role::Owner->value)->count());
        $this->assertSame(1, User::query()->where('peran', Role::Manager->value)->count());
        $this->assertSame(1, User::query()->where('peran', Role::WebManager->value)->count());
    }

    public function test_seeder_only_creates_the_real_business_accounts(): void
    {
        (new DemoOperationalSeeder)->run();

        // Exactly the three real accounts — no demo/test sign-in accounts.
        $this->assertCount(3, User::all());
        $this->assertTrue(User::query()->where('email', 'owner@tendaroderindonesia.my.id')->exists());
        $this->assertTrue(User::query()->where('email', 'manager@tendaroderindonesia.my.id')->exists());
        $this->assertTrue(User::query()->where('email', 'developer@tendaroderindonesia.my.id')->exists());

        $this->assertFalse(User::query()->where('email', 'like', '%@tendaroder.test')->exists());
        $this->assertFalse(User::query()->where('email', 'like', '%@example.%')->exists());
    }

    public function test_seeded_events_have_an_address_and_start_time(): void
    {
        (new DemoOperationalSeeder)->run();

        foreach ([
            'Pernikahan Adit & Sari',
            'Seminar Kewirausahaan SMK',
            'Festival UMKM Kota Tangerang',
            'Halal Bihalal PT Maju Bersama',
        ] as $nama) {
            $event = Event::where('nama_event', $nama)->firstOrFail();

            $this->assertNotEmpty($event->alamat);
            $this->assertNotEmpty($event->jam_mulai);
        }
    }

    public function test_reconcile_leaves_a_migrated_database_untouched(): void
    {
        $owner = User::factory()->create([
            'peran' => Role::Owner,
            'email' => 'owner@tendaroderindonesia.my.id',
        ]);

        (new DemoOperationalSeeder)->reconcileLegacyEmails();

        $this->assertSame('owner@tendaroderindonesia.my.id', $owner->refresh()->email);
        $this->assertSame(1, User::query()->where('peran', Role::Owner->value)->count());
    }
}
