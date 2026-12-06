<?php

namespace Database\Factories;

use App\Models\BudgetEvent;
use App\Models\Pengeluaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pengeluaran>
 */
class PengeluaranFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * An expense always hangs off a budget line, so the factory creates the
     * parent when the caller does not supply one. A date is never in the
     * future: the request refuses that, so a factory row must not.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'budget_event_id' => BudgetEvent::factory(),
            'tanggal_pengeluaran' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'jumlah' => fake()->numberBetween(1, 20) * 100_000,
            'keterangan' => fake()->sentence(),
        ];
    }
}
