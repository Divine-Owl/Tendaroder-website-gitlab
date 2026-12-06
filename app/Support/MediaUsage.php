<?php

namespace App\Support;

use App\Models\CatalogItem;
use App\Models\GalleryAlbumMedia;
use App\Models\KontenSitus;
use App\Models\Media;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Route;

/**
 * Where a media row is used — the one place the delete screen asks
 * (concept/pages/web-manager.md:89-90).
 *
 * Deleting media that is in use is refused, not cascaded: a content row's
 * hero or the site's logo would be left pointing at nothing. This class
 * answers the two questions the screen asks — the places, and how many — from
 * the references that exist today.
 *
 * The catalogue and the gallery tables arrive with Phase 5, and their queries
 * are registered here in the same shape as the content row's: the commit that
 * adds each table adds its query to `contentReferences()`, and the count
 * grows with it.
 */
class MediaUsage
{
    /**
     * The settings that hold a media id, with the label the delete screen
     * names them by.
     *
     * The configuration screen (Task 39) writes these three keys; the labels
     * are the ones the screen shows, so a visitor reads "Konfigurasi: logo"
     * and knows which setting to change.
     *
     * @var array<string, string>
     */
    private const MEDIA_SETTINGS = [
        'identitas.logo_media_id' => 'Konfigurasi: logo',
        'identitas.favicon_media_id' => 'Konfigurasi: favicon',
        'seo.gambar_media_id' => 'Konfigurasi: gambar berbagi',
    ];

    /**
     * The references the public content tables add — the catalogue card's
     * photo and the gallery's frames.
     *
     * The queries live here, so the class stays the one place the count is
     * computed. They are a method and not a constant because a PHP constant
     * cannot hold the closures the queries are.
     *
     * @return list<array{tempat: string, url: string}>
     */
    private static function contentReferences(Media $media): array
    {
        $references = [];

        foreach (CatalogItem::query()->where('media_id', $media->id)->orderBy('id')->get() as $item) {
            $references[] = [
                'tempat' => 'Katalog: '.$item->nama,
                'url' => '/catalogue',
            ];
        }

        foreach (GalleryAlbumMedia::query()->where('media_id', $media->id)->orderBy('id')->get() as $frame) {
            $references[] = [
                'tempat' => 'Galeri: '.($frame->album?->namaTampil() ?? 'Tanpa nama'),
                'url' => '/gallery/'.$frame->gallery_album_id,
            ];
        }

        return $references;
    }

    /**
     * The places the row is used, one entry per place.
     *
     * @return list<array{tempat: string, url: string}>
     */
    public static function references(Media $media): array
    {
        $references = [];

        foreach (KontenSitus::query()->where('media_id', $media->id)->orderBy('id')->get() as $konten) {
            $references[] = [
                'tempat' => 'Konten: '.$konten->judul,
                'url' => $konten->url(),
            ];
        }

        foreach (self::MEDIA_SETTINGS as $kunci => $label) {
            if (self::settingHolds($kunci, $media->id)) {
                $references[] = [
                    'tempat' => $label,
                    'url' => self::settingsUrl(),
                ];
            }
        }

        foreach (self::contentReferences($media) as $reference) {
            $references[] = $reference;
        }

        return $references;
    }

    /**
     * How many places use the row.
     *
     * The delete is refused while this is above zero: the visitor has to
     * replace the image or clear the reference first.
     */
    public static function count(Media $media): int
    {
        return count(self::references($media));
    }

    /**
     * Whether a media-valued setting points at this row.
     */
    private static function settingHolds(string $kunci, int $mediaId): bool
    {
        $nilai = SiteSetting::get($kunci);

        return is_numeric($nilai) && (int) $nilai === $mediaId;
    }

    /**
     * Where a settings reference leads.
     *
     * The configuration screen arrives with Task 39. Until it exists a
     * settings reference links to the dashboard, because a link to a route
     * that is not registered raises `RouteNotFoundException` and the delete
     * screen would answer with a 500 instead of the screen it promised.
     */
    private static function settingsUrl(): string
    {
        return Route::has('admin.site')
            ? route('admin.site')
            : route('admin.dashboard');
    }
}
