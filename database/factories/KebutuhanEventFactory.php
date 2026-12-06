<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\KebutuhanEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KebutuhanEvent>
 */
class KebutuhanEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A need always hangs off an event, so the factory creates the parent when
     * the caller does not supply one.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'nama_kebutuhan' => fake()->words(2, true),
            'jumlah' => fake()->numberBetween(1, 50),
            'harga' => fake()->numberBetween(1, 50) * 100_000,
        ];
    }
}
