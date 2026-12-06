<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

/**
 * The capped-resolution display variant every page shows instead of the
 * untouched original.
 *
 * A variant is a sibling file `{stem}-display.{ext}` written beside the
 * original on the same disk and folder. Its existence is purely file-based —
 * there is no DB column — so `Media::hasVariant()` checks the disk directly.
 */
final class DisplayVariant
{
    /**
     * Long-edge caps per folder, in pixels. The long edge (the larger of
     * width and height) is never served above its folder's cap; the shorter
     * edge follows proportionally.
     *
     * @var array<string, int>
     */
    public const CAPS = [
        'hero' => 1080,
        'katalog' => 720,
        'og' => 1200,
        'galeri' => 1080,
        'promo' => 1080,
        'tentang' => 1080,
    ];

    /**
     * The disk-relative variant path for a row: the original's folder and
     * stem with a `-display` suffix and the target format's extension. PNG
     * and WebP sources become WebP; JPEG sources stay JPEG.
     */
    public static function pathFor(Media $media): string
    {
        return dirname($media->path)
            .'/'
            .pathinfo($media->path, PATHINFO_FILENAME)
            .'-display.'
            .self::targetExtension($media->ekstensi);
    }

    /**
     * Write the display variant for a row. Returns false — and writes
     * nothing — when the source cannot be decoded or encoded, or when the
     * extension is not one of jpg/jpeg/png/webp. GIF/SVG rows get no variant
     * and fall back to the original.
     */
    public static function ensure(Media $media): bool
    {
        $sourceExt = strtolower($media->ekstensi);

        if (! in_array($sourceExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return false;
        }

        $disk = Storage::disk('media');

        // The decode is @-guarded, so a corrupt or truncated file yields false
        // instead of a hard error; url() then falls back to the original.
        $source = @imagecreatefromstring(@file_get_contents($disk->path($media->path)));

        if ($source === false) {
            return false;
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $cap = self::CAPS[$media->folder->value] ?? self::CAPS['hero'];

        [$targetW, $targetH] = self::targetDimensions($w, $h, $cap);

        if ($targetW === $w && $targetH === $h) {
            $canvas = $source;
        } else {
            $canvas = @imagecreatetruecolor($targetW, $targetH);

            if ($canvas === false) {
                imagedestroy($source);

                return false;
            }

            if ($sourceExt === 'png' || $sourceExt === 'webp') {
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
            }

            if (! @imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetW, $targetH, $w, $h)) {
                imagedestroy($canvas);
                imagedestroy($source);

                return false;
            }
        }

        if ($sourceExt === 'png' || $sourceExt === 'webp') {
            imagesavealpha($canvas, true);
        }

        $target = $disk->path(self::pathFor($media));

        $ok = match ($sourceExt) {
            'jpg', 'jpeg' => @imagejpeg($canvas, $target, 78),
            default => @imagewebp($canvas, $target, 78),
        };

        imagedestroy($source);

        if ($canvas !== $source) {
            imagedestroy($canvas);
        }

        return $ok;
    }

    /**
     * The destination dimensions for a source and cap.
     *
     * When the long edge exceeds the cap, both sides scale by the same
     * factor so the long edge lands exactly on the cap; the shorter edge
     * follows within ±1px of rounding. A source already within the cap
     * keeps its pixels unchanged. Both dimensions are floored at 1, so a
     * very wide or tall source can never produce a zero-sized canvas.
     *
     * @return array{int, int}
     */
    private static function targetDimensions(int $w, int $h, int $cap): array
    {
        if (max($w, $h) <= $cap) {
            return [$w, $h];
        }

        $factor = $cap / max($w, $h);

        return [
            max(1, (int) round($w * $factor)),
            max(1, (int) round($h * $factor)),
        ];
    }

    /**
     * The variant's target extension, from the source's extension.
     */
    private static function targetExtension(string $sourceExt): string
    {
        return match (strtolower($sourceExt)) {
            'jpg', 'jpeg' => 'jpg',
            'png', 'webp' => 'webp',
            default => strtolower($sourceExt),
        };
    }
}
