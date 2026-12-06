<?php

namespace Database\Factories;

use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A quote waiting for the Owner's approval. Every quote is a placeholder
     * until a real one is provided, and the row is labelled as such by the
     * media it carries.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kutipan' => fake()->sentence(12),
            'pemberi' => fake()->name(),
            'konteks' => fake()->words(2, true),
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
}
