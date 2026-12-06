<?php

namespace Database\Factories;

use App\Enums\VendorStatus;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * An active vendor of one of the four service types the report's domain
     * names, so a test that does not care about the status still gets a valid,
     * selectable row.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_vendor' => fake()->unique()->company(),
            'jenis_vendor' => fake()->randomElement(['Tenda', 'Sound System', 'Konsumsi', 'Dekorasi']),
            'alamat' => fake()->address(),
            'kontak' => fake()->phoneNumber(),
            'status_vendor' => VendorStatus::Aktif,
        ];
    }
}
