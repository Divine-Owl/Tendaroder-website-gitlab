<?php

namespace App\Models;

use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Support\DisplayVariant;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'nama',
    'path',
    'disk',
    'mime_type',
    'ekstensi',
    'ukuran',
    'jenis',
    'folder',
    'alt_text',
    'label_contoh',
    'lebar',
    'tinggi',
    'diunggah_oleh',
])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The table keeps its Indonesian name; the pluralizer would have to
     * guess what the plural of "media" is.
     *
     * @var string
     */
    protected $table = 'media';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => MediaKind::class,
            'folder' => MediaFolder::class,
            'ukuran' => 'integer',
            'label_contoh' => 'boolean',
            'lebar' => 'integer',
            'tinggi' => 'integer',
            'diunggah_oleh' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * The account that uploaded the file — always the Web Manager in this
     * phase, but stored rather than assumed.
     */
    public function diunggahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    /**
     * The public URL of the stored file.
     *
     * `path` is the stable tail (ruling R4), so a replace that overwrites the
     * file keeps this URL and every page pointing at it follows.
     */
    public function url(): string
    {
        return $this->hasVariant() ? $this->variantUrl() : $this->originalUrl();
    }

    /**
     * The public URL of the untouched original — the image as uploaded,
     * never the capped variant. Used by the detail screen's "Original file"
     * link and the fallback path.
     */
    public function originalUrl(): string
    {
        return $this->normalizeUrl($this->path);
    }

    /**
     * The public URL of the display variant, when one exists.
     */
    public function variantUrl(): string
    {
        return $this->normalizeUrl($this->variantPath());
    }

    /**
     * The disk-relative path of the display variant for this row.
     */
    public function variantPath(): string
    {
        return DisplayVariant::pathFor($this);
    }

    /**
     * Whether the display variant exists on disk. Variant existence is
     * file-based — there is no schema column to consult.
     */
    public function hasVariant(): bool
    {
        return Storage::disk('media')->exists($this->variantPath());
    }

    /**
     * Normalize a disk-relative path to a public URL.
     *
     * The stream route `/media/{path}` resolves the captured tail against the
     * media disk's root, so the public URL is the row's path under the route
     * prefix, verbatim — nothing is stripped (ruling: url() concat). The route
     * also probes `storage/app/public` as a second base, which is why the
     * legacy `/media/media/…` URLs kept working while the path convention
     * drifted; serving must rely on the disk root, not that fallback.
     */
    private function normalizeUrl(string $path): string
    {
        return '/media/'.$path;
    }

    /**
     * The byte count as the interface shows it (`1.2 MB`).
     *
     * The one formatter: the media grid, the delete dialog and the
     * dashboard's storage total all read it, so no screen divides by 1024 by
     * hand and no two screens disagree about the unit.
     */
    public static function formatUkuran(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $units = ['KB', 'MB', 'GB', 'TB'];
        $value = $bytes / 1024;
        $unit = 0;

        // The unit is promoted on the rounded value: 1 048 575 bytes is
        // 1023.999… KB, which rounds to 1024.0 KB and reads as a megabyte.
        while (round($value, 1) >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return number_format($value, 1, '.', '').' '.$units[$unit];
    }

    /**
     * This row's size, formatted — `formatUkuran()` bound to the model.
     */
    public function ukuranTeks(): string
    {
        return self::formatUkuran($this->ukuran);
    }
}
