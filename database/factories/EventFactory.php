<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A planned event with no client yet: the state the workflow starts every
     * event in, so a test that does not care about the workflow still gets a
     * valid row.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_event' => fake()->sentence(3),
            'tanggal_event' => fake()->dateTimeBetween('now', '+1 year')->format('Y-m-d'),
            'lokasi' => fake()->city(),
            'deskripsi' => fake()->paragraph(),
            'status_event' => EventStatus::Direncanakan,
            'client_id' => null,
        ];
    }
}
