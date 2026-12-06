<?php

namespace Database\Factories;

use App\Models\WikiArticle;
use App\Models\WikiArticleStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WikiArticleStep>
 */
class WikiArticleStepFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'wiki_article_id' => WikiArticle::factory(),
            'urutan' => 1,
            'text_id' => fake()->sentence(5),
            'text_en' => fake()->sentence(5),
            'media_id' => null,
        ];
    }
}
