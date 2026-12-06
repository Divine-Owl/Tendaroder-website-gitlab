<?php

namespace Database\Factories;

use App\Models\CatalogPackage;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A line without a package: the name and the price are what the Client
     * saw, and the package they came from may be gone.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'catalog_package_id' => null,
            'nama_item' => fake()->words(2, true),
            'tier' => null,
            'harga_contoh' => null,
            'jumlah' => 1,
        ];
    }

    /**
     * A line made from a package.
     *
     * The snapshot columns are copied from the package, so the line shows
     * what the Client saw even after the catalogue moves on.
     */
    public function forPackage(CatalogPackage $package): static
    {
        return $this->state(fn (): array => [
            'catalog_package_id' => $package->id,
            'nama_item' => $package->item->nama,
            'tier' => $package->tier,
            'harga_contoh' => $package->harga,
        ]);
    }
}
