<?php

namespace Database\Factories;

use App\Enums\SettingGroup;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteSetting>
 */
class SiteSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A stored SEO row with an empty value — enough to prove a key is unique
     * without claiming a default the specification does not state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kunci' => fake()->unique()->word().'.'.fake()->unique()->word(),
            'kelompok' => SettingGroup::Seo,
            'nilai' => [],
        ];
    }
}
