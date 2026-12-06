<?php

namespace Tests\Feature\Vendor;

use App\Enums\EventVendorStatus;
use App\Enums\VendorStatus;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\Vendor;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The vendor module's foundation — the two tables, the two status
 * vocabularies, and the models' relationships
 * (concept/09-data-model.md:24-33, :46-54; concept/06-vendor-management.md:40-74).
 *
 * It proves the schema the specification names, the two enums the screens read
 * their chips from, the relations' extremes resolving through soft deletes,
 * and the restrictive foreign keys: everything Tasks 20-23 build on, and
 * nothing that belongs to them.
 */
class VendorDomainTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The columns the specification mandates for `vendors`, in the order the
     * migration declares them (concept/09-data-model.md, Vendor), plus the
     * soft-delete marker this phase's ruling adds.
     *
     * @var list<string>
     */
    private const VENDOR_COLUMNS = [
        'id',
        'nama_vendor',
        'jenis_vendor',
        'alamat',
        'kontak',
        'status_vendor',
        'deleted_at',
        'created_at',
        'updated_at',
    ];

    /**
     * The columns the specification mandates for `event_vendors`, in the
     * migration's order (concept/09-data-model.md, Event_Vendor), plus the two
     * columns the master plan's amendments add, plus the four the vendor
     * account adds (owner decision 2026-11-09).
     *
     * @var list<string>
     */
    private const EVENT_VENDOR_COLUMNS = [
        'id',
        'event_id',
        'vendor_id',
        'kebutuhan_event_id',
        'status_vendor',
        'alasan_penolakan',
        // The vendor's own answer, beside the staff/owner decision above.
        'konfirmasi',
        'catatan_vendor',
        'dikonfirmasi_pada',
        'vendor_seen_at',
        'deleted_at',
        'created_at',
        'updated_at',
    ];

    public function test_the_vendors_table_has_the_spec_columns(): void
    {
        // Compared in declaration order, not sorted: the migration's order is a
        // requirement, and sorting both sides would let a reorder pass unseen.
        // getColumnListing() reads information_schema ordered by ordinal_position.
        $this->assertSame(self::VENDOR_COLUMNS, Schema::getColumnListing('vendors'));
    }

    public function test_the_event_vendors_table_has_the_spec_columns(): void
    {
        // Declaration order matters here — event → vendor → need, the master
        // plan's one order everywhere — so both sides stay unsorted.
        $this->assertSame(self::EVENT_VENDOR_COLUMNS, Schema::getColumnListing('event_vendors'));
    }

    public function test_the_vendor_status_has_exactly_the_two_specified_values(): void
    {
        // The whole vocabulary, not a count: an added, lost or renamed case
        // must fail here, because these words are what the column stores.
        $this->assertSame(
            ['Aktif', 'Nonaktif'],
            array_map(static fn (VendorStatus $status): string => $status->value, VendorStatus::cases()),
        );

        // The stored value is already the specification's Indonesian word, so
        // the label is it — no second translation table for the screens.
        $this->assertSame(['id' => 'Aktif', 'en' => 'Active'], VendorStatus::Aktif->label());
        $this->assertSame(['id' => 'Nonaktif', 'en' => 'Inactive'], VendorStatus::Nonaktif->label());
    }

    public function test_the_relation_status_has_exactly_the_three_specified_values(): void
    {
        $this->assertSame(
            ['Menunggu Persetujuan', 'Disetujui', 'Ditolak'],
            array_map(static fn (EventVendorStatus $status): string => $status->value, EventVendorStatus::cases()),
        );

        $this->assertSame(['id' => 'Menunggu Persetujuan', 'en' => 'Pending approval'], EventVendorStatus::MenungguPersetujuan->label());
        $this->assertSame(['id' => 'Disetujui', 'en' => 'Approved'], EventVendorStatus::Disetujui->label());
        $this->assertSame(['id' => 'Ditolak', 'en' => 'Rejected'], EventVendorStatus::Ditolak->label());

        // Only a pending relation may be decided; the Owner's approve and
        // reject routes read this one rule rather than re-testing the case.
        $this->assertTrue(EventVendorStatus::MenungguPersetujuan->isPending());
        $this->assertFalse(EventVendorStatus::Disetujui->isPending());
        $this->assertFalse(EventVendorStatus::Ditolak->isPending());
    }

    public function test_the_status_chip_tone_lives_on_the_enum(): void
    {
        // One assertion per case: an inline map in a later view cannot silently
        // replace the enum's answer, and a changed tone fails on its own line.
        // Approved is forest, rejected is rust (concept/11-ui-visual-direction.md:263-265).
        $this->assertSame('text-forest', VendorStatus::Aktif->tone());
        $this->assertSame('text-rust', VendorStatus::Nonaktif->tone());

        $this->assertNull(EventVendorStatus::MenungguPersetujuan->tone());
        $this->assertSame('text-forest', EventVendorStatus::Disetujui->tone());
        $this->assertSame('text-rust', EventVendorStatus::Ditolak->tone());
    }

    public function test_a_vendor_can_be_created_with_its_relations(): void
    {
        $event = Event::factory()->create();
        $needs = KebutuhanEvent::factory()->count(2)->for($event)->create();

        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'Tenda Jaya',
            'jenis_vendor' => 'Tenda',
        ]);

        $relations = $needs->map(fn (KebutuhanEvent $need): EventVendor => EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]));

        // A second vendor on the same event, so "this vendor's rows only" is
        // asserted against a real complement rather than an empty one.
        $otherVendor = Vendor::factory()->create(['nama_vendor' => 'Cahaya Sound']);
        $otherRelation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $otherVendor->id,
            'kebutuhan_event_id' => $needs->first()->id,
        ]);

        $this->assertTrue($vendor->exists);
        $this->assertSame(VendorStatus::Aktif, $vendor->status_vendor);
        $this->assertSame(VendorStatus::Aktif, $vendor->fresh()->status_vendor);

        // Both directions resolve, and `eventVendors()` returns this vendor's
        // rows only — the other vendor's relation on the same event is absent.
        $relationIds = $vendor->eventVendors()->orderBy('id')->pluck('id')->all();

        $this->assertSame($relations->pluck('id')->sort()->values()->all(), $relationIds);
        $this->assertNotContains($otherRelation->id, $relationIds);
        $this->assertTrue($relations->first()->vendor->is($vendor));
    }

    public function test_a_relation_resolves_its_event_vendor_and_need(): void
    {
        $event = Event::factory()->create();
        $need = KebutuhanEvent::factory()->for($event)->create(['nama_kebutuhan' => 'Tenda 5x5']);
        $vendor = Vendor::factory()->create(['nama_vendor' => 'Tenda Jaya']);

        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $this->assertTrue($relation->event->is($event));
        $this->assertTrue($relation->vendor->is($vendor));
        $this->assertTrue($relation->need->is($need));

        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor);
        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->fresh()->status_vendor);
    }

    public function test_a_relation_names_a_deactivated_vendor_and_a_deactivated_need(): void
    {
        $event = Event::factory()->create();
        $need = KebutuhanEvent::factory()->for($event)->create(['nama_kebutuhan' => 'Tenda 5x5']);
        $vendor = Vendor::factory()->create(['nama_vendor' => 'Tenda Jaya']);

        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $vendor->delete();
        $need->delete();

        // concept/06-vendor-management.md:74 — an inactive vendor stays in old
        // records, so the relation must keep naming it rather than rendering an
        // em dash where the name belongs. The need behaves the same way.
        $reloaded = EventVendor::findOrFail($relation->id);

        $this->assertNotNull($reloaded->vendor);
        $this->assertSame('Tenda Jaya', $reloaded->vendor->nama_vendor);
        $this->assertTrue($reloaded->vendor->trashed());

        $this->assertNotNull($reloaded->need);
        $this->assertSame('Tenda 5x5', $reloaded->need->nama_kebutuhan);
        $this->assertTrue($reloaded->need->trashed());
    }

    public function test_the_relation_factory_links_a_need_of_the_same_event(): void
    {
        // A relation across two events is a row no screen ever creates, so the
        // factory derives the need from the event; this pins that it does.
        $relation = EventVendor::factory()->create();

        $need = KebutuhanEvent::withTrashed()->find($relation->kebutuhan_event_id);

        $this->assertNotNull($need);
        $this->assertSame($relation->event_id, $need->event_id);
    }

    public function test_a_soft_deleted_vendor_disappears_without_losing_its_row(): void
    {
        $vendor = Vendor::factory()->create(['nama_vendor' => 'Tenda Jaya']);
        $relation = EventVendor::factory()->create(['vendor_id' => $vendor->id]);

        $vendor->delete();

        $this->assertNull(Vendor::find($vendor->id));
        $this->assertSame(0, Vendor::query()->count());

        $trashed = Vendor::withTrashed()->find($vendor->id);

        $this->assertNotNull($trashed);
        $this->assertTrue($trashed->trashed());
        $this->assertDatabaseHas('vendors', ['id' => $vendor->id]);

        // The relation is not swept away with its vendor, and it still names it.
        $this->assertDatabaseHas('event_vendors', ['id' => $relation->id, 'vendor_id' => $vendor->id]);
        $this->assertSame('Tenda Jaya', EventVendor::find($relation->id)->vendor->nama_vendor);
    }

    public function test_a_soft_deleted_relation_disappears_without_losing_its_row(): void
    {
        $relation = EventVendor::factory()->create();

        $relation->delete();

        $this->assertNull(EventVendor::find($relation->id));
        $this->assertSame(0, EventVendor::query()->count());

        $trashed = EventVendor::withTrashed()->find($relation->id);

        $this->assertNotNull($trashed);
        $this->assertTrue($trashed->trashed());
        $this->assertDatabaseHas('event_vendors', ['id' => $relation->id]);
    }

    /**
     * The two audit payloads, and the key that tells them apart.
     *
     * The closed audit vocabulary files a vendor record and an event relation
     * under the same `vendor` entity (concept/08-reports-audit.md:96-115), so
     * `id_event_vendor` is the only thing a later reader can use to know which
     * row it is holding — and the restored event detail already reads a
     * payload key to tell one audit row from another.
     */
    public function test_the_audit_payloads_tell_a_relation_from_a_vendor_record(): void
    {
        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'Tenda Jaya',
            'jenis_vendor' => 'Tenda',
            'alamat' => 'Jl. Asia Afrika 8',
            'kontak' => '081200000001',
        ]);

        $relation = EventVendor::factory()->create(['vendor_id' => $vendor->id]);

        // The vendor record's five facts in the ratified order, with the status
        // as its database value because the payload is JSON.
        $vendorPayload = $vendor->auditPayload();

        $this->assertSame(
            ['id_vendor', 'nama_vendor', 'jenis_vendor', 'alamat', 'kontak', 'status_vendor'],
            array_keys($vendorPayload),
        );
        $this->assertSame($vendor->id, $vendorPayload['id_vendor']);
        $this->assertSame('Tenda Jaya', $vendorPayload['nama_vendor']);
        $this->assertSame('Aktif', $vendorPayload['status_vendor']);

        // The relation's five, led by the discriminator.
        $relationPayload = $relation->auditPayload();

        $this->assertSame(
            ['id_event_vendor', 'id_event', 'id_vendor', 'id_kebutuhan', 'status_vendor'],
            array_keys($relationPayload),
        );
        $this->assertSame($relation->id, $relationPayload['id_event_vendor']);
        $this->assertSame($relation->event_id, $relationPayload['id_event']);
        $this->assertSame($vendor->id, $relationPayload['id_vendor']);
        $this->assertSame($relation->kebutuhan_event_id, $relationPayload['id_kebutuhan']);
        $this->assertSame('Menunggu Persetujuan', $relationPayload['status_vendor']);
    }

    /**
     * The three foreign keys of `event_vendors`, one dataset each.
     *
     * @return array<string, array{string}>
     */
    public static function foreignKeys(): array
    {
        return [
            'event_id' => ['event_id'],
            'vendor_id' => ['vendor_id'],
            'kebutuhan_event_id' => ['kebutuhan_event_id'],
        ];
    }

    /**
     * Each key refuses a reference to a row that does not exist — the
     * restrictive foreign key, proved for all three rather than the first.
     */
    #[DataProvider('foreignKeys')]
    public function test_the_relations_foreign_keys_are_enforced(string $column): void
    {
        $event = Event::factory()->create();
        $need = KebutuhanEvent::factory()->for($event)->create();
        $vendor = Vendor::factory()->create();

        $row = [
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
            'status_vendor' => EventVendorStatus::MenungguPersetujuan->value,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // The database has no row 999999, so only the key under test can
        // reject this insert.
        $row[$column] = 999_999;

        $this->expectException(QueryException::class);

        DB::table('event_vendors')->insert($row);
    }
}
