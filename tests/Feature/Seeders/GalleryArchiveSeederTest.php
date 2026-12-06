<?php

namespace Tests\Feature\Seeders;

use App\Enums\KontenStatus;
use App\Models\GalleryAlbum;
use App\Models\GalleryAlbumMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The gallery seeded from the live site's archives (owner decision
 * 2026-11-09): one approved, stand-alone album of real event photos.
 */
class GalleryArchiveSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_archive_seeder_creates_an_approved_album_with_frames(): void
    {
        $this->seed(\Database\Seeders\GalleryArchiveSeeder::class);

        $album = GalleryAlbum::firstOrFail();
        $this->assertSame(KontenStatus::Disetujui, $album->status);
        $this->assertSame('Dokumentasi Acara — Tenda Roder', $album->nama_acara);
        $this->assertNotNull($album->disetujui_pada);

        $frames = GalleryAlbumMedia::where('gallery_album_id', $album->id)->get();
        $this->assertCount(14, $frames);

        // Frames carry media + order + a caption.
        foreach ($frames as $frame) {
            $this->assertNotNull($frame->media_id);
            $this->assertNotSame('', (string) $frame->keterangan);
        }

        $urutan = $frames->pluck('urutan')->sort()->values()->all();
        $this->assertSame(range(1, 14), $urutan);
    }

    public function test_the_seeder_is_idempotent(): void
    {
        $this->seed(\Database\Seeders\GalleryArchiveSeeder::class);
        $this->seed(\Database\Seeders\GalleryArchiveSeeder::class);

        $this->assertSame(1, GalleryAlbum::count());
        $this->assertSame(14, GalleryAlbumMedia::count());
    }
}
