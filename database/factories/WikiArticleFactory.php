<?php

namespace Database\Factories;

use App\Models\WikiArticle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WikiArticle>
 */
class WikiArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'audience' => 'staff',
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'title_id' => Str::title($title),
            'title_en' => Str::title($title),
            'body_id' => fake()->sentence(6),
            'body_en' => fake()->sentence(6),
            'urutan' => 0,
            'aktif' => true,
            'penulis_id' => null,
        ];
    }
}
