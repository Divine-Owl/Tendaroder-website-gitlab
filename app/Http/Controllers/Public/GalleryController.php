<?php

namespace App\Http\Controllers\Public;

use App\Enums\EventVendorStatus;
use App\Enums\JenisAcara;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Models\GalleryAlbum;
use App\Models\KontenSitus;
use Illuminate\Http\Request;

/**
 * The portfolio gallery (concept/pages/gallery.md).
 *
 * The index shows approved albums with a frame count and a type filter.
 * The show page resolves one approved album by its id or 404, lists its
 * items (for a recorded event) or its typed caption (for a stand-alone
 * album), renders the media grid, and provides the CSS :target lightbox.
 */
class GalleryController extends PublicController
{
    /**
     * The bilingual copy of the gallery pages.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'index.title' => [
            'id' => 'Galeri Portofolio',
            'en' => 'Portfolio Gallery',
        ],
        'index.subline' => [
            'id' => 'Dokumentasi event yang pernah ditangani.',
            'en' => 'Documentation of events we have worked on.',
        ],
        'index.placeholder' => [
            'id' => 'Setiap momen terdokumentasi dengan baik.',
            'en' => 'Every moment, well documented.',
        ],
        'index.empty' => [
            'id' => 'Belum ada dokumentasi yang tayang.',
            'en' => 'No documentation is published yet.',
        ],
        'index.empty.cta' => [
            'id' => 'Hubungi kami',
            'en' => 'Contact us',
        ],
        'index.filter.all' => [
            'id' => 'Semua',
            'en' => 'All',
        ],
        'index.frames' => [
            'id' => 'foto',
            'en' => 'photos',
        ],
        'show.unit' => [
            'id' => 'unit',
            'en' => 'units',
        ],
        'show.back' => [
            'id' => '← Kembali ke galeri',
            'en' => '← Back to gallery',
        ],
        'show.empty' => [
            'id' => 'Belum ada foto.',
            'en' => 'No photos yet.',
        ],
        'show.items.title' => [
            'id' => 'Item yang dipasok',
            'en' => 'Items supplied',
        ],
        'show.items.recorded' => [
            'id' => 'Item berasal dari data acara yang tercatat.',
            'en' => 'Items are sourced from the recorded event data.',
        ],
        'show.items.standalone' => [
            'id' => 'Dokumentasi mandiri dari acara ini.',
            'en' => 'Standalone documentation of this event.',
        ],
        'show.case_study' => [
            'id' => 'Studi kasus',
            'en' => 'Case study',
        ],
        'show.lightbox.close' => [
            'id' => 'Tutup',
            'en' => 'Close',
        ],
        'show.lightbox.previous' => [
            'id' => 'Sebelumnya',
            'en' => 'Previous',
        ],
        'show.lightbox.next' => [
            'id' => 'Berikutnya',
            'en' => 'Next',
        ],
    ];

    /**
     * The gallery index — approved albums, the type filter, 25/page.
     */
    public function index(Request $request)
    {
        // A fragment request (the JS in-place filter swap) wants only the
        // album grid, not the full page. Detected up front; the data below
        // is shared by both paths.
        $fragment = $request->wantsJson()
            || $request->header('X-Requested-With') === 'XMLHttpRequest';

        $jenis = $request->query('jenis');

        // Validate against JenisAcara values; an unknown value falls back to
        // all albums (never an error).
        $jenisEnum = null;
        if (is_string($jenis) && $jenis !== '') {
            foreach (JenisAcara::cases() as $case) {
                if ($case->value === $jenis) {
                    $jenisEnum = $case;
                    break;
                }
            }
        }

        $query = GalleryAlbum::disetujui()
            ->with(['frames.media'])
            ->orderBy('tanggal_acara', 'desc')
            ->orderBy('id', 'desc');

        if ($jenisEnum !== null) {
            $query->where('jenis_acara', $jenisEnum->value);
        }

        $albums = $query->paginate(25)->withQueryString();

        $data = [
            'english' => self::COPY,
            'albums' => $albums,
            'activeJenis' => $jenisEnum?->value,
            'jenisOptions' => JenisAcara::cases(),
            'locale' => app()->getLocale(),
            'title' => 'Galeri Portofolio — PT Tenda Roder Indonesia',
            'description' => 'Dokumentasi foto dan video event yang pernah ditangani PT Tenda Roder Indonesia.',
            'canonical' => route('gallery.index'),
        ];

        if ($fragment) {
            // Same data, rendered through publicView so the fragment carries
            // the identical formatters (tanggal, rupiah, site) the index
            // passes to the partial.
            return response()->json([
                'html' => $this->publicView('public.gallery._albums', $data)->render(),
            ]);
        }

        return $this->publicView('public.gallery.index', $data);
    }

    /**
     * One approved album by id, or 404.
     */
    public function show(Request $request, int $album)
    {
        $album = GalleryAlbum::disetujui()
            ->with(['frames.media', 'event.needs.eventVendors.vendor'])
            ->find($album);

        if ($album === null) {
            abort(404);
        }

        // For a recorded event: the need names and quantities come from
        // Kebutuhan_Event, the suppliers of each need from Event_Vendor. A
        // plate that invents a supplier name would be worse than a plate that
        // states the vendors of the event it can prove.
        $items = null;
        $itemsStandalone = false;

        if ($album->event_id !== null && $album->event !== null) {
            $items = $album->event->needs
                ->map(fn ($need): array => [
                    'nama' => $need->nama_kebutuhan,
                    'jumlah' => $need->jumlah,
                    'vendor' => $need->eventVendors
                        ->where('status_vendor', EventVendorStatus::Disetujui)
                        ->map(fn ($link): string => $link->vendor?->nama_vendor)
                        ->filter(fn ($name): bool => $name !== null)
                        ->unique()
                        ->values(),
                ])
                ->values();
        } else {
            $itemsStandalone = true;
        }

        // The case-study link: an approved article that carries this album's
        // event (concept/pages/gallery.md:34).
        $caseStudy = null;
        if ($album->event_id !== null) {
            $caseStudy = KontenSitus::query()
                ->where('jenis', KontenJenis::Artikel)
                ->where('status', KontenStatus::Disetujui)
                ->where('event_id', $album->event_id)
                ->orderBy('id')
                ->first();
        }

        return $this->publicView('public.gallery.show', [
            'english' => self::COPY,
            'album' => $album,
            'frames' => $album->frames,
            'items' => $items,
            'itemsStandalone' => $itemsStandalone,
            'caseStudy' => $caseStudy,
            'title' => $album->namaTampil().' — PT Tenda Roder Indonesia',
            'description' => 'Galeri foto dan video: '.$album->namaTampil(),
            'canonical' => route('gallery.show', $album->id),
        ]);
    }
}
