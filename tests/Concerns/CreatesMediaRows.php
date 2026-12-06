<?php

namespace Tests\Concerns;

use App\Enums\MediaFolder;
use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Build real media rows on a faked media disk.
 *
 * Shared by the DisplayVariant tests and the media:display-variants command
 * tests, which both need a real detectable image file and its media row.
 */
trait CreatesMediaRows
{
    /**
     * The media disk is faked once per test; rowWithImage() calls Storage::fake
     * each time it builds a row, which would wipe any earlier row's file.
     */
    private bool $mediaFaked = false;

    private function rowWithImage(MediaFolder $folder, int $w, int $h, string $ext = 'jpg'): Media
    {
        if (! $this->mediaFaked) {
            Storage::fake('media');
            $this->mediaFaked = true;
        }

        $path = 'media/'.$folder->value.'/'.Str::ulid().'.'.$ext;

        // Keep the fake upload alive while reading it: the UploadedFile holds
        // a tmpfile() stream, which is deleted when the object is dropped.
        $image = UploadedFile::fake()->image('tenda.'.$ext, $w, $h);

        Storage::disk('media')->put($path, file_get_contents($image->getPathname()));

        return Media::factory()->create([
            'path' => $path, 'folder' => $folder, 'ekstensi' => $ext,
            'lebar' => $w, 'tinggi' => $h,
        ]);
    }
}
