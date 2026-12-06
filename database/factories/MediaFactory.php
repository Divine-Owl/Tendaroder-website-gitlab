<?php

namespace Database\Factories;

use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A 16:9 JPEG in the hero folder, still labelled "contoh" — the state a
     * fresh upload lands in (ruling R6).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'hero-tenda.jpg',
            'path' => 'media/hero/'.Str::ulid().'.jpg',
            'disk' => 'media',
            'mime_type' => 'image/jpeg',
            'ekstensi' => 'jpg',
            'ukuran' => 240000,
            'jenis' => MediaKind::Gambar,
            'folder' => MediaFolder::Hero,
            'alt_text' => 'Tenda roder putih di halaman acara',
            'label_contoh' => true,
            'lebar' => 1600,
            'tinggi' => 900,
            'diunggah_oleh' => User::factory(),
        ];
    }

    /**
     * A licensed placeholder — the default state, spelled out for a test
     * that cares.
     */
    public function contoh(): static
    {
        return $this->state(fn (): array => ['label_contoh' => true]);
    }

    /**
     * Proven photography: the Web Manager has cleared the "contoh" label.
     */
    public function asli(): static
    {
        return $this->state(fn (): array => ['label_contoh' => false]);
    }

    /**
     * A row the integrity check must find: no alt text at all (ruling R7).
     */
    public function tanpaAlt(): static
    {
        return $this->state(fn (): array => ['alt_text' => null]);
    }
}
