<?php

namespace Database\Factories;

use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promotion>
 */
class PromotionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A promotion whose period runs from today, waiting for the Owner's
     * approval.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'judul' => fake()->sentence(3),
            'potongan' => fake()->randomElement(['10%', '20%', 'Gratis']),
            'keterangan' => fake()->sentence(),
            'mulai' => today()->toDateString(),
            'selesai' => today()->addDays(30)->toDateString(),
            'urutan' => 0,
            'status' => KontenStatus::Menunggu,
            'penulis_id' => fn (): int => User::factory()->create([
                'peran' => Role::Staff,
                'sub_kelas_staff' => StaffSubclass::Marketing,
            ])->id,
            'disetujui_oleh' => null,
            'disetujui_pada' => null,
            'catatan_penolakan' => null,
        ];
    }

    /**
     * A promotion whose period spans today.
     */
    public function active(): static
    {
        return $this->state(fn (): array => [
            'mulai' => today()->subDays(5)->toDateString(),
            'selesai' => today()->addDays(5)->toDateString(),
        ]);
    }

    /**
     * A promotion whose period has passed.
     */
    public function ended(): static
    {
        return $this->state(fn (): array => [
            'mulai' => today()->subDays(30)->toDateString(),
            'selesai' => today()->subDay()->toDateString(),
        ]);
    }
}
