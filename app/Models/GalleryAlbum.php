<?php

namespace App\Models;

use App\Enums\JenisAcara;
use App\Enums\KontenStatus;
use App\Models\Concerns\GovernedContent;
use Carbon\CarbonInterface;
use Database\Factories\GalleryAlbumFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A gallery album (concept/pages/gallery.md:23-34).
 *
 * An album either documents a **recorded** event or stands alone with four
 * typed facts — never both, and never neither. The album is the governed
 * unit: its frames follow it, and changing the set of frames returns the
 * album to `menunggu`.
 *
 * The four `*Tampil()` helpers are the one home of the "recorded wins"
 * precedence: a recorded album reads its facts from its event, and a
 * stand-alone album reads its own.
 */
#[Fillable(['event_id', 'nama_acara', 'jenis_acara', 'tanggal_acara', 'lokasi', 'keterangan', 'penulis_id'])]
class GalleryAlbum extends Model
{
    /** @use HasFactory<GalleryAlbumFactory> */
    use GovernedContent, HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_acara' => JenisAcara::class,
            'tanggal_acara' => 'date',
            'status' => KontenStatus::class,
            'event_id' => 'integer',
            'penulis_id' => 'integer',
            'disetujui_oleh' => 'integer',
            'disetujui_pada' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * The recorded event the album documents, when it documents one.
     *
     * A soft-deleted event resolves to null, and the album falls back to the
     * facts it typed.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * The album's frames, in the plate's order.
     *
     * The frames are read through the join model, because the pivot carries
     * the order and the caption of each frame.
     */
    public function frames(): HasMany
    {
        return $this->hasMany(GalleryAlbumMedia::class, 'gallery_album_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    /**
     * The name the plate shows — the recorded event's, or the typed one.
     */
    public function namaTampil(): ?string
    {
        return $this->event?->nama_event ?? $this->nama_acara;
    }

    /**
     * The event type the plate shows and the gallery filter reads.
     *
     * The recorded event carries no type — the Event table has no such
     * column — so the album's own type is the answer. The precedence is
     * written here once, so a later column on the event needs no change
     * here.
     */
    public function jenisTampil(): ?JenisAcara
    {
        return $this->event?->jenis_acara ?? $this->jenis_acara;
    }

    /**
     * The date the plate shows — the recorded event's, or the typed one.
     */
    public function tanggalTampil(): ?CarbonInterface
    {
        return $this->event?->tanggal_event ?? $this->tanggal_acara;
    }

    /**
     * The location the plate shows — the recorded event's, or the typed one.
     */
    public function lokasiTampil(): ?string
    {
        return $this->event?->lokasi ?? $this->lokasi;
    }
}
