<?php

namespace Database\Factories;

use App\Models\CatalogCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CatalogCategory>
 */
class CatalogCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * An active category with no creator: the state the catalogue's own tests
     * need, since the tab is what they read.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nama = fake()->unique()->words(2, true);

        return [
            'nama' => Str::title($nama),
            'nama_en' => Str::title($nama),
            // The random suffix keeps faker's unique() words from colliding
            // once they are slugged: the column is unique, the words are not.
            'slug' => Str::slug($nama).'-'.Str::lower(Str::random(6)),
            'urutan' => 0,
            'aktif' => true,
            'created_by_id' => null,
        ];
    }

    /**
     * A retired category — the tab the catalogue no longer offers.
     */
    public function nonaktif(): static
    {
        return $this->state(fn (): array => ['aktif' => false]);
    }
}
