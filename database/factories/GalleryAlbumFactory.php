<?php

namespace Database\Factories;

use App\Enums\JenisAcara;
use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GalleryAlbum>
 */
class GalleryAlbumFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A stand-alone album with its four typed facts, waiting for the
     * Owner's approval.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => null,
            'nama_acara' => fake()->words(3, true),
            'jenis_acara' => fake()->randomElement(JenisAcara::cases()),
            'tanggal_acara' => fake()->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
            'lokasi' => fake()->city(),
            'keterangan' => fake()->sentence(),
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
     * A recorded album — one that documents an event the system holds.
     *
     * The four typed facts are empty: a recorded album reads them from its
     * event.
     */
    public function recorded(): static
    {
        return $this->state(fn (): array => [
            'event_id' => Event::factory(),
            'nama_acara' => null,
            'jenis_acara' => null,
            'tanggal_acara' => null,
            'lokasi' => null,
        ]);
    }

    /**
     * A stand-alone album — one whose event is not in the system.
     */
    public function standalone(): static
    {
        return $this->state(fn (): array => ['event_id' => null]);
    }
}
