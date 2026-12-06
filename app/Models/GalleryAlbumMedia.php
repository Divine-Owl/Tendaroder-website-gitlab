<?php

namespace App\Models;

use Database\Factories\GalleryAlbumMediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One frame of a gallery album — the join row that carries the plate's order
 * and the frame's caption (concept/pages/gallery.md:27-33).
 *
 * The row carries no status of its own: the **album** is the governed unit,
 * and a change to the set of frames returns the album to `menunggu`.
 */
#[Fillable(['gallery_album_id', 'media_id', 'urutan', 'keterangan'])]
class GalleryAlbumMedia extends Model
{
    /** @use HasFactory<GalleryAlbumMediaFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gallery_album_id' => 'integer',
            'media_id' => 'integer',
            'urutan' => 'integer',
        ];
    }

    /**
     * The album the frame belongs to.
     */
    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'gallery_album_id');
    }

    /**
     * The picture the frame shows.
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }
}
