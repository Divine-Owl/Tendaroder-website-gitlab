<?php

namespace Database\Factories;

use App\Models\GalleryAlbum;
use App\Models\GalleryAlbumMedia;
use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GalleryAlbumMedia>
 */
class GalleryAlbumMediaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * One frame of an album, with the picture it shows.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gallery_album_id' => fn (): int => GalleryAlbum::factory()->create()->id,
            'media_id' => Media::factory(),
            'urutan' => 0,
            'keterangan' => fake()->sentence(4),
        ];
    }
}
