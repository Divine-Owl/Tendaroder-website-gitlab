<?php

namespace App\Http\Controllers\Public;

use App\Enums\MediaFolder;
use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use App\Models\Media;
use App\Models\Promotion;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Support\TentEstimator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The home page (concept/04-public-site.md:21-57).
 *
 * One vertical scroll of nine sections: the hero, the promotion band, the
 * catalogue preview, the about band, the labelled "trusted by" band, the
 * capabilities, the quote rail, the booking call and the footer. Every
 * section reads approved content only; a band with nothing to show is left
 * out rather than filled with a placeholder that pretends to be content.
 */
class HomeController extends PublicController
{
    use BuildsCalculatorData;

    /**
     * The bilingual copy of the home page.
     *
     * Keyed by a stable rule, carrying the Indonesian line and its English
     * companion. The view reads the pair; it never compares a message
     * string.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'hero.title' => [
            'id' => 'Sewa tenda roder dan perlengkapan event untuk acara Anda.',
            'en' => 'Tenda Roder tents and event equipment for your occasion.',
        ],
        'hero.eyebrow' => [
            'id' => 'Tenda Roder · Sewa Tenda Event',
            'en' => 'Tenda Roder · Event Tent Rentals',
        ],
        'hero.services' => [
            'id' => 'Lihat Layanan',
            'en' => 'See the services',
        ],
        'hero.contact' => [
            'id' => 'Hubungi kami di WhatsApp',
            'en' => 'Reach us on WhatsApp',
        ],
        // The expectation line under the hero CTA: the gate asks for a
        // Client account, so the promise is made before the click, not after.
        'hero.bookingNote' => [
            'id' => 'Pemesanan memerlukan akun Client — daftar gratis.',
            'en' => 'Booking needs a Client account — free to register.',
        ],
        'promotions.title' => [
            'id' => 'Promosi',
            'en' => 'Promotions',
        ],
        'promotions.more' => [
            'id' => 'Selengkapnya',
            'en' => 'See all',
        ],
        'catalogue.title' => [
            'id' => 'Katalog',
            'en' => 'Catalogue',
        ],
        'catalogue.empty' => [
            'id' => 'Belum ada item yang tayang.',
            'en' => 'No item is published yet.',
        ],
        'catalogue.more' => [
            'id' => 'Lihat Katalog',
            'en' => 'See the catalogue',
        ],
        'about.title' => [
            'id' => 'Tentang kami',
            'en' => 'About us',
        ],
        'about.body' => [
            'id' => 'PT Tenda Roder Indonesia adalah perusahaan pendukung acara yang menyediakan tenda roder dan perlengkapan event di Jabodetabek sejak 2023.',
            'en' => 'PT Tenda Roder Indonesia is an event support company providing Tenda Roder tents and event equipment in the Jabodetabek area since 2023.',
        ],
        'about.more' => [
            'id' => 'Baca tentang kami',
            'en' => 'Read about us',
        ],
        'about.service.roder' => [
            'id' => 'Tenda Roder',
            'en' => 'Tenda Roder',
        ],
        'about.service.sound' => [
            'id' => 'Sound System',
            'en' => 'Sound system',
        ],
        'about.service.stage' => [
            'id' => 'Panggung Rigging',
            'en' => 'Stage rigging',
        ],
        'about.service.equipment' => [
            'id' => 'Perlengkapan Event',
            'en' => 'Event equipment',
        ],
        // The trust band states verifiable facts (Report.md company profile,
        // Pamphlet.md service area) — never invented logos or unearned
        // social proof.
        'trusted.title' => [
            'id' => 'Kami melayani se-Jabodetabek sejak 2023.',
            'en' => 'Serving the Jabodetabek area since 2023.',
        ],
        'trusted.body' => [
            'id' => 'Kami menyewakan tenda roder, sound system, panggung rigging, dan perlengkapan event untuk pameran, konser, acara perusahaan, hingga acara keluarga. Konsultasikan kebutuhan acara Anda melalui WhatsApp atau formulir konsultasi.',
            'en' => 'We rent Tenda Roder tents, sound systems, stage rigging, and event equipment for exhibitions, concerts, corporate events, and family gatherings. Talk through your event’s needs on WhatsApp or the consultation form.',
        ],
        'trusted.more' => [
            'id' => 'Lihat tentang kami',
            'en' => 'See about us',
        ],
        'capabilities.title' => [
            'id' => 'Apa yang kami kelola',
            'en' => 'What we manage',
        ],
        'capabilities.event' => [
            'id' => 'Event Management',
            'en' => 'Event management',
        ],
        'capabilities.event.body' => [
            'id' => 'Perencanaan, pelaksanaan, dan catatan kebutuhan acara.',
            'en' => 'The planning, the running, and the record of what the event needed.',
        ],
        'capabilities.vendor' => [
            'id' => 'Vendor Network',
            'en' => 'Vendor network',
        ],
        'capabilities.vendor.body' => [
            'id' => 'Mitra pemasok yang terhubung ke setiap kebutuhan acara.',
            'en' => 'The suppliers connected to every need of an event.',
        ],
        'capabilities.budget' => [
            'id' => 'Anggaran Transparan',
            'en' => 'Transparent budget',
        ],
        'capabilities.budget.body' => [
            'id' => 'Rencana anggaran dan realisasi pengeluaran yang tercatat.',
            'en' => 'A budget plan and a recorded realisation of every expense.',
        ],
        'capabilities.consultation' => [
            'id' => 'Konsultasi Online',
            'en' => 'Online consultation',
        ],
        'capabilities.consultation.body' => [
            'id' => 'Konsultasi kebutuhan tenda dan perlengkapan sebelum memesan.',
            'en' => 'A consultation on tents and equipment before you order.',
        ],
        'testimonials.title' => [
            'id' => 'Testimoni',
            'en' => 'Testimonials',
        ],
        'testimonials.more' => [
            'id' => 'Semua testimoni',
            'en' => 'All testimonials',
        ],
        'quote.previous' => [
            'id' => 'Sebelumnya',
            'en' => 'Previous',
        ],
        'quote.next' => [
            'id' => 'Berikutnya',
            'en' => 'Next',
        ],
        'booking.title' => [
            'id' => 'Rencanakan acara Anda bersama kami.',
            'en' => 'Plan your event with us.',
        ],
        'booking.body' => [
            'id' => 'Ceritakan kebutuhan tenda dan perlengkapan event Anda; tim kami menghubungi Anda untuk mengonfirmasi paket dan harga.',
            'en' => 'Tell us what your event needs; our team will call you back to confirm the package and the price.',
        ],
        'booking.cta' => [
            'id' => 'Pesan Sekarang',
            'en' => 'Book now',
        ],
    ];

    /**
     * The home page.
     */
    public function index(Request $request)
    {
        $promotions = Promotion::disetujui()
            ->active()
            ->orderBy('urutan')
            ->orderBy('id')
            ->take(3)
            ->get();

        $items = CatalogItem::disetujui()
            ->with(['packages', 'media'])
            ->orderBy('urutan')
            ->orderBy('nama')
            ->take(3)
            ->get();

        $this->urutkanPaket($items);

        $testimonials = Testimonial::disetujui()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        // The hero photo comes from the site settings (owner decision
        // 2026-11-09): the Manager or Web Manager chooses it in the admin, so
        // the homepage reads the setting rather than auto-picking the first
        // hero-folder media. Empty falls back to the first hero media.
        $heroId = SiteSetting::get('identitas.hero_media_id');

        $hero = $heroId !== null
            ? Media::find($heroId)
            : Media::query()
                ->where('folder', MediaFolder::Hero)
                ->orderBy('id')
                ->first();

        // The homepage embeds the tent calculator — the same form and result
        // panel as /kalkulator (public.components.calculator) — between the
        // catalogue preview and the about band. In its default, no-query state
        // it renders the empty prompt; submitting it navigates to the standalone
        // calculator page.
        $tents = $this->tents();
        $headcount = $this->headcount($request->query('tamu'));
        $layout = $this->layout($request->query('tata_letak'));
        $tent = $this->tent($request->query('tenda'), $tents);

        $estimate = $headcount === null || $layout === null || $tent === null
            ? null
            : TentEstimator::estimate($headcount, $layout, $tent['packages'], $tent['harga_m2'], $tent['module']);

        return $this->publicView('public.home', [
            'english' => array_merge(self::COPY, self::CALCULATOR_COPY),
            'promotions' => $promotions,
            'items' => $items,
            'testimonials' => $testimonials,
            'hero' => $hero,
            'quoteIndex' => $this->quoteIndex($request, $testimonials->count()),
            'tents' => $tents,
            'headcount' => $headcount,
            'layout' => $layout,
            'selectedTent' => $tent['slug'] ?? null,
            'estimate' => $estimate,
            'bookingUrl' => route('booking', $tent === null ? [] : ['item' => $tent['slug']]),
            'title' => 'PT Tenda Roder Indonesia — Setiap acara punya cerita.',
            'description' => 'Sewa tenda roder dan perlengkapan event di Jabodetabek: katalog, galeri dokumentasi, promo, dan pemesanan bersama PT Tenda Roder Indonesia.',
            'canonical' => route('home'),
        ]);
    }

    /**
     * The quote the rail shows — `?quote=N`, one-based and clamped.
     *
     * The rail is a URL state, so the choice survives a reload and a shared
     * link, and the keyboard reaches it without a line of script.
     */
    private function quoteIndex(Request $request, int $count): int
    {
        if ($count === 0) {
            return 0;
        }

        $requested = (int) $request->query('quote', 1);

        return max(1, min($count, $requested));
    }

    /**
     * The item's sizes in the order the plate reads them.
     *
     * Cheapest first — the natural reading for size options, not the order
     * the rows happen to be stored in.
     *
     * @param  Collection<int, CatalogItem>  $items
     */
    private function urutkanPaket($items): void
    {
        $items->each(function (CatalogItem $item): void {
            $item->setRelation(
                'packages',
                $item->packages->sortBy(
                    fn (CatalogPackage $package): int => $package->harga,
                ),
            );
        });
    }
}
