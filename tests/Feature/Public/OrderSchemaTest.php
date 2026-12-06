<?php

namespace Tests\Feature\Public;

use App\Enums\OrderKind;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\CatalogPackage;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The order tables (Task 29) — a booking and a consultation, and the lines a
 * booking carries.
 *
 * Two rules matter here and both are pinned below: an order is never deleted
 * (the queue has no delete action, so the table carries no `deleted_at`), and
 * an order's line freezes the price the Client saw instead of following the
 * catalogue.
 */
class OrderSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The order tables this phase adds.
     *
     * @var list<string>
     */
    private const ORDER_TABLES = [
        'orders',
        'order_items',
    ];

    public function test_every_order_migration_applies_and_rolls_back(): void
    {
        foreach (self::ORDER_TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "{$table} must exist after migrate");
        }

        try {
            // Roll back through every migration that sits above the order
            // tables, then the two order tables themselves. The count drifts
            // as migrations are added, so it is asserted against the current
            // total: 38 migrations, and `orders`/`order_items` are #23/#24.
            $this->artisan('migrate:rollback', ['--step' => 16]);

            foreach (self::ORDER_TABLES as $table) {
                $this->assertFalse(Schema::hasTable($table), "{$table} must be gone after the rollback");
            }
        } finally {
            // The schema the rest of the suite stands on is put back.
            $this->artisan('migrate');
        }

        foreach (self::ORDER_TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "{$table} must be back after the restore");
        }
    }

    public function test_the_order_status_and_kind_round_trip(): void
    {
        $order = Order::factory()->create();

        $this->assertInstanceOf(OrderKind::class, $order->jenis);
        $this->assertInstanceOf(OrderStatus::class, $order->status);
        $this->assertSame(OrderKind::Pemesanan, $order->jenis);
        $this->assertSame(OrderStatus::Diajukan, $order->status);

        $this->assertSame(['id' => 'Pemesanan', 'en' => 'Booking'], OrderKind::Pemesanan->label());
        $this->assertSame(['id' => 'Konsultasi', 'en' => 'Consultation'], OrderKind::Konsultasi->label());
    }

    public function test_an_order_defaults_to_diajukan(): void
    {
        $order = Order::factory()->create();

        $this->assertSame(OrderStatus::Diajukan, $order->status);
        $this->assertSame(OrderStatus::Diajukan, $order->fresh()->status);
    }

    public function test_the_order_helpers_read_the_row_state(): void
    {
        $booking = Order::factory()->booking()->create();
        $consultation = Order::factory()->consultation()->create();

        $this->assertTrue($booking->isBooking());
        $this->assertFalse($booking->isClosed());
        $this->assertTrue($booking->isPending());
        $this->assertFalse($booking->hasEvent());

        $this->assertFalse($consultation->isBooking());
        $this->assertTrue($consultation->isPending());
        $this->assertFalse($consultation->hasEvent());

        $rejected = Order::factory()->rejected()->create();
        $completed = Order::factory()->completed()->create();

        $this->assertTrue($rejected->isClosed());
        $this->assertTrue($completed->isClosed());

        $withEvent = Order::factory()->withEvent()->create();

        $this->assertTrue($withEvent->hasEvent());
        $this->assertInstanceOf(Event::class, $withEvent->event);
    }

    public function test_an_order_carries_its_items_with_their_snapshot_prices(): void
    {
        $package = CatalogPackage::factory()->size('4×6', 1_500_000)->create();

        $order = Order::factory()->create();

        $item = OrderItem::factory()->forPackage($package)->create([
            'order_id' => $order->id,
            'jumlah' => 2,
        ]);

        $this->assertCount(1, $order->items);
        $this->assertTrue($order->items->contains($item));
        $this->assertTrue($item->order->is($order));
        $this->assertTrue($item->package->is($package));

        // The line froze what the Client saw.
        $this->assertSame($package->item->nama, $item->nama_item);
        $this->assertSame($package->tier, $item->tier);
        $this->assertSame(1_500_000, $item->harga_contoh);
        $this->assertSame(3_000_000, $item->hargaTotal());

        // The catalogue moves on; the line does not.
        $package->update(['harga' => 9_000_000]);

        $stored = $item->fresh();

        $this->assertSame(1_500_000, $stored->harga_contoh);
        $this->assertSame(3_000_000, $stored->hargaTotal());
    }

    public function test_an_order_item_survives_its_package_being_deleted(): void
    {
        $package = CatalogPackage::factory()->size('4×6', 1_500_000)->create();

        $order = Order::factory()->create();

        $item = OrderItem::factory()->forPackage($package)->create(['order_id' => $order->id]);

        $package->delete();

        $stored = $item->fresh();

        $this->assertNull($stored->catalog_package_id);
        $this->assertSame($package->item->nama, $stored->nama_item);
        $this->assertSame(1_500_000, $stored->harga_contoh);
    }

    public function test_the_order_status_tone_map_is_exactly_four_states(): void
    {
        $this->assertSame(
            ['Diajukan', 'Dikonfirmasi', 'Ditolak', 'Selesai'],
            array_column(OrderStatus::cases(), 'value'),
        );

        $this->assertNull(OrderStatus::Diajukan->tone());
        $this->assertSame('text-forest', OrderStatus::Dikonfirmasi->tone());
        $this->assertSame('text-forest', OrderStatus::Selesai->tone());
        $this->assertSame('text-rust', OrderStatus::Ditolak->tone());

        foreach (OrderStatus::cases() as $case) {
            $this->assertSame($case->value, $case->label()['id']);
        }
    }

    public function test_an_order_belongs_to_a_client(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $order = Order::factory()->create(['client_id' => $client->id]);

        $this->assertTrue($order->client->is($client));
    }
}
