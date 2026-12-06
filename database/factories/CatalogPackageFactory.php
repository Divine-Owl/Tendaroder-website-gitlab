<?php

namespace Database\Factories;

use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatalogPackage>
 */
class CatalogPackageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A size option on an item of its own — the item is created without its
     * packages, so a package never brings more packages with it.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'catalog_item_id' => fn (): int => CatalogItem::factory()->withoutPackages()->create()->id,
            // The size is the tier (user decision 2026-11-05).
            'tier' => '4×6',
            'harga' => 1_500_000,
            'keterangan' => fake()->sentence(4),
        ];
    }

    /**
     * A package of a specific size.
     */
    public function size(string $size, int $harga): static
    {
        return $this->state(fn (): array => [
            'tier' => $size,
            'harga' => $harga,
        ]);
    }
}
