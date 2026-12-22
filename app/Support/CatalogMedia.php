<?php

namespace App\Support;

use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use UnexpectedValueException;

/**
 * The shared upload path of a catalogue item's photo, used by the vendor's
 * item form and the Manager's (owner decision 2026-11-09).
 *
 * The photo is a single image stored under the media disk's `media/katalog`
 * folder as a `Media` row — the same row the item's `media_id` names. The
 * helper is deliberately detached from any controller: a caller passes the
 * uploaded file and the actor who uploaded it, and gets the Media row back.
 */
final class CatalogMedia
{
    /**
     * Store the file and return the Media row that names it.
     *
     * The light path the Manager's item form uses: the file lands, the row
     * follows, no replacement, no rollback of the file.
     */
    public static function store(UploadedFile $file, User $actor): Media
    {
        return self::storeInFolder($file, $actor, MediaFolder::Katalog);
    }

    /**
     * Store a JPEG or WebP image into any MediaFolder with rollback-safe
     * cleanup if database insertion fails.
     */
    public static function storeInFolder(
        UploadedFile $file,
        User $actor,
        MediaFolder $folder = MediaFolder::Katalog,
        ?string $altText = null,
    ): Media {
        $extension = self::extensionFor($file);

        $path = Storage::disk('media')->putFileAs(
            'media/'.$folder->value,
            $file,
            Str::ulid().'.'.$extension,
        );

        if ($path === false) {
            throw new UnexpectedValueException('The uploaded file could not be stored.');
        }

        try {
            return DB::transaction(function () use ($file, $actor, $folder, $altText, $path, $extension): Media {
                [$lebar, $tinggi] = self::dimensions($path);
                $fallbackAlt = Str::limit((string) ($altText ?: $file->getClientOriginalName()), 255, '');

                return Media::create([
                    'nama' => $file->getClientOriginalName(),
                    'path' => $path,
                    'disk' => 'media',
                    'mime_type' => $file->getMimeType(),
                    'ekstensi' => $extension,
                    'ukuran' => $file->getSize(),
                    'jenis' => MediaKind::Gambar,
                    'folder' => $folder,
                    'alt_text' => $fallbackAlt,
                    'label_contoh' => false,
                    'lebar' => $lebar,
                    'tinggi' => $tinggi,
                    'diunggah_oleh' => $actor->getKey(),
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('media')->delete($path);

            throw $exception;
        }
    }

    /**
     * Store a catalogue item's single photo with the full vendor contract:
     * alt text from the item name, a transaction that also removes the
     * item's previous photo row, and a failed transaction deleting the file
     * it just wrote (the same pattern `MediaController::store` follows).
     *
     * `$replaced` is the item's previous photo row, if any: it is
     * soft-deleted so the item points at the new row alone.
     */
    public static function storeForItem(
        UploadedFile $file,
        User $actor,
        string $altText,
        ?Media $replaced = null,
    ): Media {
        $extension = self::extensionFor($file);

        $path = Storage::disk('media')->putFileAs(
            'media/'.MediaFolder::Katalog->value,
            $file,
            Str::ulid().'.'.$extension,
        );

        if ($path === false) {
            throw new UnexpectedValueException('The uploaded file could not be stored.');
        }

        try {
            return DB::transaction(function () use ($file, $actor, $altText, $path, $extension, $replaced): Media {
                [$lebar, $tinggi] = self::dimensions($path);

                $media = Media::create([
                    'nama' => $file->getClientOriginalName(),
                    'path' => $path,
                    'disk' => 'media',
                    'mime_type' => $file->getMimeType(),
                    'ekstensi' => $extension,
                    'ukuran' => $file->getSize(),
                    'jenis' => MediaKind::Gambar,
                    'folder' => MediaFolder::Katalog,
                    'alt_text' => $altText,
                    'label_contoh' => false,
                    'lebar' => $lebar,
                    'tinggi' => $tinggi,
                    'diunggah_oleh' => $actor->getKey(),
                ]);

                if ($replaced !== null) {
                    $replaced->delete();
                }

                return $media;
            });
        } catch (\Throwable $exception) {
            Storage::disk('media')->delete($path);

            throw $exception;
        }
    }

    /**
     * The extension the stored file gets, derived from the file's own mime
     * type so a crafted filename never writes another format's extension
     * into the public path.
     */
    private static function extensionFor(UploadedFile $file): string
    {
        $extension = $file->guessExtension();

        if (! in_array($extension, ['jpg', 'jpeg', 'webp'], true)) {
            throw new UnexpectedValueException('The uploaded file is not an accepted image format.');
        }

        return $extension === 'jpeg' ? 'jpg' : $extension;
    }

    /**
     * The width and height of the stored file.
     *
     * @return array{0: int|null, 1: int|null}
     */
    private static function dimensions(string $path): array
    {
        $dimensions = @getimagesize(Storage::disk('media')->path($path));

        if ($dimensions === false) {
            return [null, null];
        }

        return [$dimensions[0] ?? null, $dimensions[1] ?? null];
    }
}
