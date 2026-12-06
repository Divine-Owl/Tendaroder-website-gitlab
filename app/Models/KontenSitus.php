<?php

namespace App\Models;

use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use Database\Factories\KontenSitusFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A stored site-content row: a service-area page or a blog article
 * (concept/09-data-model.md:105-135).
 *
 * One article per event (concept/12-seo-content.md:92) is an **application**
 * rule, not a database one: a guide and a case study may both exist, and
 * only `studi_kasus` is unique per event. An expression index cannot say
 * that, so the content request refuses the second case study and this table
 * deliberately carries no index for it. Do not add one.
 */
#[Fillable([
    'jenis',
    'slug',
    'judul',
    'ringkasan',
    'isi',
    'jenis_artikel',
    'event_id',
    'parent_id',
    'status',
    'penulis_id',
    'media_id',
    'meta_title',
    'meta_description',
    'judul_en',
    'ringkasan_en',
    'isi_en',
    'meta_title_en',
    'meta_description_en',
    'disetujui_oleh',
    'disetujui_pada',
    'catatan_penolakan',
])]
class KontenSitus extends Model
{
    /** @use HasFactory<KontenSitusFactory> */
    use HasFactory;

    /**
     * The table keeps its Indonesian name; the pluralizer would have to
     * guess what the plural of "situs" is.
     *
     * @var string
     */
    protected $table = 'konten_situs';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => KontenJenis::class,
            'jenis_artikel' => JenisArtikel::class,
            'status' => KontenStatus::class,
            'event_id' => 'integer',
            'parent_id' => 'integer',
            'penulis_id' => 'integer',
            'media_id' => 'integer',
            'disetujui_oleh' => 'integer',
            'disetujui_pada' => 'datetime',
        ];
    }

    /**
     * The hero/OG image, from the Media Library.
     *
     * Media is soft-deleted, so this resolves the live row; a caller that
     * needs to notice a trashed image must ask for it explicitly.
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    /**
     * The Marketing account that wrote the row.
     */
    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penulis_id');
    }

    /**
     * The recorded event a case study recaps, when there is one.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * The parent area a district page hangs under.
     */
    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * The child area/district pages.
     */
    public function anak(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * The public path this row publishes at — the kind chooses the family.
     */
    public function url(): string
    {
        return match ($this->jenis) {
            KontenJenis::Area => '/areas/'.$this->slug,
            KontenJenis::Artikel => '/blog/'.$this->slug,
        };
    }

    /**
     * Whether an English title exists — the switch the `hreflang` pair and
     * the "pages missing translations" check read
     * (concept/12-seo-content.md:102, concept/pages/web-manager.md:155).
     */
    public function punyaTerjemahan(): bool
    {
        return filled($this->judul_en);
    }
}
