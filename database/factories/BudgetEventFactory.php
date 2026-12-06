<?php

namespace Database\Factories;

use App\Enums\BudgetEventStatus;
use App\Models\BudgetEvent;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BudgetEvent>
 */
class BudgetEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A budget line always hangs off an event, so the factory creates the
     * parent when the caller does not supply one.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'nama_anggaran' => fake()->words(2, true),
            'kategori_biaya' => fake()->randomElement([
                'Penyewaan Tenda',
                'Sound System',
                'Konsumsi',
                'Dekorasi',
                'Biaya Lain-lain',
            ]),
            'anggaran' => fake()->numberBetween(1, 50) * 100_000,
            'keterangan' => fake()->sentence(),
            'status_budget' => BudgetEventStatus::MenungguPersetujuan,
            'catatan_penolakan' => null,
        ];
    }
}
