<?php

namespace App\Http\Controllers\Public;

use App\Models\CatalogCategory;
use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The catalogue — the approved items as spec plates (concept/pages/catalogue.md).
 *
 * Every item reads as a plate: its 4:5 photo, its name, its capacity, its
 * three tiers with right-aligned tabular prices, and one "Pesan" link. The
 * page is read-only; the items are paginated at 25 and ordered by their
 * editorial sequence.
 *
 * The plates are filed under category tabs (owner decision 2026-11-09): the
 * active categories in their editorial order, "Semua" first and default, and
 * `?kategori=<slug>` narrows the grid. The catalogue is vendor-owned, so a
 * card also names the vendor the item comes from.
 */
class CatalogueController extends PublicController
{
    /**
     * The bilingual copy of the catalogue page.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'title' => [
            'id' => 'Katalog',
            'en' => 'Catalogue',
        ],
        'subline' => [
            'id' => 'Harga bersifat perkiraan; harga final melalui konsultasi.',
            'en' => 'Prices are approximate; final price via consultation.',
        ],
        'placeholder' => [
            'id' => 'Tenda dan perlengkapan pilihan untuk acara Anda.',
            'en' => 'Selected tents and equipment for your event.',
        ],
        'Tersedia' => [
            'id' => 'Tersedia',
            'en' => 'Available',
        ],
        'Terbatas' => [
            'id' => 'Terbatas',
            'en' => 'Limited',
        ],
        'Habis' => [
            'id' => 'Habis',
            'en' => 'Out of stock',
        ],
        'pesan' => [
            'id' => 'Pesan',
            'en' => 'Book',
        ],
        'roder.title' => [
            'id' => 'Dekorasi Tenda Roder',
            'en' => 'Tenda Roder Decor',
        ],
        'roder.subtitle' => [
            'id' => 'Model dan warna kain dekorasi yang tersedia untuk tenda roder.',
            'en' => 'Decor models and fabric colours available for Tenda Roder tents.',
        ],
        'roder.model' => [
            'id' => 'Model dekorasi',
            'en' => 'Decor model',
        ],
        'roder.colour' => [
            'id' => 'Warna kain dekorasi',
            'en' => 'Fabric colour',
        ],
        'longTerm.title' => [
            'id' => 'Sewa Jangka Panjang',
            'en' => 'Long-term Rental',
        ],
        'longTerm.body' => [
            'id' => 'Tenda roder tersedia untuk sewa harian, mingguan, dan bulanan. Paket jangka panjang — hubungi untuk penawaran.',
            'en' => 'Tenda Roder tents rent daily, weekly, and monthly. Long-term packages — ask for a quote.',
        ],
        'empty' => [
            'id' => 'Belum ada item — admin mengusulkan katalog.',
            'en' => 'No item yet — the admin proposes the catalogue.',
        ],
        // The category tab bar (owner decision 2026-11-09): "Semua" is the
        // default tab, so the bare catalogue keeps showing every item.
        'tab.all' => [
            'id' => 'Semua',
            'en' => 'All',
        ],
        // The card's vendor line: the label the supplied name sits under.
        'vendor' => [
            'id' => 'Vendor',
            'en' => 'Vendor',
        ],
        // The per-category empty state: a real sentence, not a blank grid.
        'kategori.empty' => [
            'id' => 'Belum ada item di kategori ini.',
            'en' => 'No items in this category yet.',
        ],
    ];

    /**
     * The ten roder decor models (concept/pages/catalogue.md:43-50).
     *
     * @var list<string>
     */
    private const RODER_MODELS = [
        'Kain Plafon',
        'Sentris',
        'Gelombang',
        'Kain Juntai',
        'Serut',
        'Modifikasi',
        'VIP',
        'Fairy Light',
        'Lampu Bintang Juntai',
        'Lengkap Tirai',
    ];

    /**
     * The sixteen fabric colours (concept/pages/catalogue.md:51-53).
     *
     * @var list<string>
     */
    private const FABRIC_COLOURS = [
        'Putih',
        'Merah',
        'Hijau',
        'Biru',
        'Gold',
        'Pink',
        'Hitam',
        'Silver',
        'Orange',
        'Cokelat',
        'Ungu',
        'Biru Muda',
        'Biru BCA',
        'Pink Fanta',
        'Moka',
        'Hijau Botol',
    ];

    /**
     * The catalogue page.
     */
    public function index(Request $request)
    {
        // A fragment request (the JS in-place pagination swap) wants only the
        // grid, not the full page. Detected up front; the data below is shared
        // by both paths.
        $fragment = $request->wantsJson()
            || $request->header('X-Requested-With') === 'XMLHttpRequest';

        // The tab bar reads the active categories alone, in their editorial
        // order (owner decision 2026-11-09).
        $categories = CatalogCategory::aktif()
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        // The tab filter. The active list is the register of what exists, so
        // an unknown or retired slug — a stale link — falls back to "Semua"
        // rather than 404: the page is a directory, and a retired tab is a
        // stale link, not a missing page.
        $slug = $request->query('kategori');
        $activeCategory = is_string($slug) && $slug !== ''
            ? $categories->firstWhere('slug', $slug)
            : null;

        // Eager-load everything the grid now reads — the vendor it names, the
        // tab it sits under, its tiers and its photo — so no card ever fires a
        // query of its own.
        $query = CatalogItem::disetujui()
            ->with(['vendor', 'category', 'packages', 'media'])
            ->orderBy('urutan')
            ->orderBy('nama');

        if ($activeCategory !== null) {
            $query->where('category_id', $activeCategory->id);
        }

        // withQueryString carries ?kategori=… into every page link, so a page
        // change never drops the chosen tab.
        $items = $query->paginate(25)->withQueryString();

        $this->urutkanPaket($items);

        $data = [
            'english' => self::COPY,
            'items' => $items,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'roderModels' => self::RODER_MODELS,
            'fabricColours' => self::FABRIC_COLOURS,
            'locale' => app()->getLocale(),
            'title' => 'Katalog — PT Tenda Roder Indonesia',
            'description' => 'Katalog sewa tenda roder dan perlengkapan event di Jabodetabek. Pelaminan, tenda bazar, sound system, panggung rigging, dan lainnya.',
            'canonical' => route('catalogue.index'),
        ];

        if ($fragment) {
            // Same data, rendered through publicView so the fragment carries
            // the identical formatters (tanggal, rupiah, site) the index
            // passes to the partial.
            return response()->json([
                'html' => $this->publicView('public.catalogue._grid', $data)->render(),
            ]);
        }

        return $this->publicView('public.catalogue', $data);
    }

    /**
     * Sort each item's packages into the Basic / Standard / Premium order.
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
