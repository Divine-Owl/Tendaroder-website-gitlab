<?php

namespace App\Http\Controllers\Public;

use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Models\GalleryAlbum;
use App\Models\KontenSitus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The blog (concept/pages/blog.md, concept/12-seo-content.md:67-93).
 *
 * The index is a featured article and a hairline row list — no sidebar, no
 * archive, no category blogroll. The article page is a magazine page: the
 * title in the display role, the body at 68ch, and — for a case study — the
 * facts, the items and the album of the recorded event it recaps.
 *
 * Only approved articles are public, and an article that is not approved
 * answers 404, never 403 and never a blank page.
 */
class BlogController extends PublicController
{
    /**
     * The bilingual copy of the blog pages.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'index.title' => [
            'id' => 'Blog',
            'en' => 'Blog',
        ],
        'index.subline' => [
            'id' => 'Panduan, studi kasus, dan rekap acara yang pernah kami kerjakan.',
            'en' => 'Guides, case studies, and write-ups of the events we have run.',
        ],
        'index.placeholder' => [
            'id' => 'Catatan panduan dan kabar terbaru dari tim kami.',
            'en' => 'Guides and the latest news from our team.',
        ],
        'index.empty' => [
            'id' => 'Belum ada artikel yang tayang.',
            'en' => 'No article is published yet.',
        ],
        'index.empty.cta' => [
            'id' => 'Lihat galeri kami',
            'en' => 'See our gallery',
        ],
        'index.featured' => [
            'id' => 'Artikel pilihan',
            'en' => 'Featured article',
        ],
        'index.filter.all' => [
            'id' => 'Semua',
            'en' => 'All',
        ],
        'show.approval' => [
            'id' => 'Disetujui',
            'en' => 'Approved',
        ],
        'show.author' => [
            'id' => 'Ditulis oleh',
            'en' => 'Written by',
        ],
        'show.case_study.title' => [
            'id' => 'Rekap acara',
            'en' => 'The event in short',
        ],
        'show.facts.name' => [
            'id' => 'Nama acara',
            'en' => 'Event name',
        ],
        'show.facts.location' => [
            'id' => 'Lokasi',
            'en' => 'Location',
        ],
        'show.facts.date' => [
            'id' => 'Tanggal',
            'en' => 'Date',
        ],
        'show.case_study.items' => [
            'id' => 'Item yang dipasok',
            'en' => 'Items supplied',
        ],
        'show.case_study.album' => [
            'id' => 'Lihat album foto',
            'en' => 'See the photo album',
        ],
        'show.unit' => [
            'id' => 'unit',
            'en' => 'units',
        ],
        'show.related' => [
            'id' => 'Artikel lain',
            'en' => 'More articles',
        ],
        'show.cta.title' => [
            'id' => 'Rencanakan acara Anda',
            'en' => 'Plan your event',
        ],
        'show.cta.body' => [
            'id' => 'Ceritakan kebutuhan tenda dan perlengkapan event Anda; tim kami menghubungi Anda untuk mengonfirmasi paket dan harga.',
            'en' => 'Tell us what your event needs; our team will call you back to confirm the package and the price.',
        ],
        'show.cta.booking' => [
            'id' => 'Pesan Sekarang',
            'en' => 'Book now',
        ],
        'show.cta.whatsapp' => [
            'id' => 'Tanya lewat WhatsApp',
            'en' => 'Ask on WhatsApp',
        ],
    ];

    /**
     * The blog index — the featured article and the row list.
     */
    public function index(Request $request)
    {
        $jenis = $this->jenisArtikel($request->query('jenis_artikel'));

        $articles = $this->artikelQuery()
            ->when($jenis !== null, fn ($query) => $query->where('jenis_artikel', $jenis->value))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        // The featured article is the newest approved case study; without one
        // it is the newest article. Both come from the filtered set, so the
        // filter narrows the page as a whole.
        $featured = $articles->first(
            fn (KontenSitus $article): bool => $article->jenis_artikel === JenisArtikel::StudiKasus
        ) ?? $articles->first();

        $list = $featured === null
            ? collect()
            : $articles->reject(fn (KontenSitus $article): bool => $article->id === $featured->id)->values();

        return $this->publicView('public.blog.index', [
            'english' => self::COPY,
            'articles' => $articles,
            'featured' => $featured,
            'list' => $list,
            'activeJenis' => $jenis?->value,
            'jenisOptions' => JenisArtikel::cases(),
            'title' => 'Blog — PT Tenda Roder Indonesia',
            'description' => 'Panduan, studi kasus, dan rekap acara dari PT Tenda Roder Indonesia.',
            'canonical' => route('blog.index'),
        ]);
    }

    /**
     * One approved article by its slug, or 404.
     */
    public function show(Request $request, string $slug)
    {
        $article = $this->artikelQuery()
            ->with(['media', 'penulis', 'event.needs'])
            ->where('slug', $slug)
            ->first();

        if ($article === null) {
            abort(404);
        }

        // A case study reads the recorded event: its facts, its needs and its
        // approved album (concept/pages/blog.md:35-37, concept/12-seo-content.md:75).
        $event = $article->event;
        $items = $event?->needs->map(fn ($need): array => [
            'nama' => $need->nama_kebutuhan,
            'jumlah' => $need->jumlah,
        ])->values();

        $album = null;
        if ($event !== null) {
            $album = GalleryAlbum::disetujui()
                ->where('event_id', $event->id)
                ->orderBy('id')
                ->first();
        }

        // Two or three related articles: the newest approved ones that are
        // not this article.
        $related = $this->artikelQuery()
            ->where('id', '!=', $article->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(3)
            ->get();

        return $this->publicView('public.blog.show', [
            'english' => self::COPY,
            'article' => $article,
            'event' => $event,
            'items' => $items,
            'album' => $album,
            'related' => $related,
            'whatsappUrl' => $this->whatsappUrl(),
            'title' => $article->judul.' — PT Tenda Roder Indonesia',
            'description' => $article->ringkasan ?: 'Artikel dari PT Tenda Roder Indonesia.',
            'canonical' => route('blog.show', $article->slug),
        ]);
    }

    /**
     * The approved article scope — the one place the blog reads articles.
     *
     * @return Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    private function artikelQuery()
    {
        return KontenSitus::query()
            ->where('jenis', KontenJenis::Artikel)
            ->where('status', KontenStatus::Disetujui);
    }

    /**
     * The requested article type — a known value or nothing.
     *
     * An unknown value falls back to every article, never to an error.
     */
    private function jenisArtikel(mixed $value): ?JenisArtikel
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        foreach (JenisArtikel::cases() as $case) {
            if ($case->value === $value) {
                return $case;
            }
        }

        return null;
    }
}
