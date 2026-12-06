<?php

namespace Database\Factories;

use App\Enums\JenisAcara;
use App\Enums\OrderKind;
use App\Enums\OrderStatus;
use App\Models\Event;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A booking that was just submitted: the state the workflow starts every
     * order in, so a test that does not care about the workflow still gets a
     * valid row.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenis' => OrderKind::Pemesanan,
            // The Client who submitted it. The User factory's default role is
            // Client, which is the only role an order may belong to.
            'client_id' => User::factory(),
            'status' => OrderStatus::Diajukan,
            'jenis_acara' => fake()->randomElement(JenisAcara::cases()),
            'tanggal_acara' => fake()->dateTimeBetween('+1 week', '+6 months')->format('Y-m-d'),
            'lokasi' => fake()->city(),
            'topik' => null,
            'preferensi_waktu' => null,
            'keterangan' => fake()->sentence(),
            'alasan_penolakan' => null,
            'event_id' => null,
        ];
    }

    /**
     * A booking — the kind that carries an event's date and location.
     */
    public function booking(): static
    {
        return $this->state(fn (): array => ['jenis' => OrderKind::Pemesanan]);
    }

    /**
     * A consultation — the kind that carries a topic instead.
     */
    public function consultation(): static
    {
        return $this->state(fn (): array => [
            'jenis' => OrderKind::Konsultasi,
            'jenis_acara' => null,
            'tanggal_acara' => null,
            'lokasi' => null,
            'topik' => fake()->sentence(4),
        ]);
    }

    /**
     * A confirmed order.
     */
    public function confirmed(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Dikonfirmasi]);
    }

    /**
     * A refused order, with the reason it was refused.
     */
    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => OrderStatus::Ditolak,
            'alasan_penolakan' => 'Tanggal acara sudah lewat.',
        ]);
    }

    /**
     * A finished order.
     */
    public function completed(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Selesai]);
    }

    /**
     * An order that already became an event.
     */
    public function withEvent(): static
    {
        return $this->state(fn (): array => ['event_id' => Event::factory()]);
    }
}
