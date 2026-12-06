<?php

namespace App\Http\Controllers\Public;

use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use App\Support\TentEstimator;

/**
 * The data the tent calculator renders — shared by the standalone /kalkulator
 * page (CalculatorController) and the homepage's embedded calculator section
 * (HomeController), so the two never drift apart.
 *
 * Carries the calculator's bilingual copy and the query/estimator plumbing.
 * A host controller gives it the current request's query and hands the result
 * to the `public.components.calculator` partial.
 *
 * @see CalculatorController
 * @see HomeController
 */
trait BuildsCalculatorData
{
    /**
     * The bilingual copy of the calculator section (page and home band share
     * the same keys; each host may override the heading).
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const CALCULATOR_COPY = [
        'title' => [
            'id' => 'Kalkulator tenda',
            'en' => 'Tent calculator',
        ],
        'subline' => [
            'id' => 'Perkirakan luas tenda dan biayanya dari jumlah tamu. Angka ini perkiraan, bukan penawaran.',
            'en' => 'Approximate the tent area and its cost from your headcount. These figures are an estimate, not a quotation.',
        ],
        'field.tamu' => [
            'id' => 'Jumlah tamu',
            'en' => 'Number of guests',
        ],
        'field.tamu.help' => [
            'id' => 'Antara 10 dan 5.000 tamu. Jumlah ini yang menentukan luas tenda.',
            'en' => 'Between 10 and 5,000 guests. This number sets the tent area.',
        ],
        'field.tata_letak' => [
            'id' => 'Tata letak',
            'en' => 'Layout',
        ],
        'layout.berdiri' => [
            'id' => 'Berdiri / Standing reception',
            'en' => 'Standing reception',
        ],
        'layout.berdiri.note' => [
            'id' => 'Resepsi berdiri tanpa meja.',
            'en' => 'A standing reception without tables.',
        ],
        'layout.banquet' => [
            'id' => 'Banquet',
            'en' => 'Banquet',
        ],
        'layout.banquet.note' => [
            'id' => 'Meja bundar dan kursi untuk setiap tamu.',
            'en' => 'Round tables and a chair for every guest.',
        ],
        'layout.booth' => [
            'id' => 'Booth expo',
            'en' => 'Booth expo',
        ],
        'layout.booth.note' => [
            'id' => 'Bilik pameran dan lorong pengunjung.',
            'en' => 'Exhibition booths with visitor aisles.',
        ],
        'density.berdiri' => [
            'id' => '±0,8 m² per tamu',
            'en' => '±0.8 m² per guest',
        ],
        'density.banquet' => [
            'id' => '±1,8 m² per tamu',
            'en' => '±1.8 m² per guest',
        ],
        'density.booth' => [
            'id' => '±3,0 m² per tamu',
            'en' => '±3.0 m² per guest',
        ],
        'assumption.module' => [
            'id' => 'Modul tenda',
            'en' => 'Tent bay',
        ],
        'field.tenda' => [
            'id' => 'Jenis tenda',
            'en' => 'Tent type',
        ],
        'field.tenda.help' => [
            'id' => 'Tarif per meter persegi berbeda antar jenis tenda.',
            'en' => 'The per-square-metre rate differs by tent type.',
        ],
        'perM2' => [
            'id' => '/ m²',
            'en' => '/ m²',
        ],
        'sizes' => [
            'id' => 'Ukuran tersedia',
            'en' => 'Available sizes',
        ],
        // How each type grows. The Konvensional frame is cut to order; Serut
        // and Transparan are built from a square bay, so their sizes are whole
        // multiples of it. Serut lists one size and Transparan lists two, so
        // the sentence is chosen from the catalogue rather than assumed.
        'tent.freeform' => [
            'id' => 'Ukuran bebas, minimal 4 × 6 m.',
            'en' => 'Any size, from 4 × 6 m up.',
        ],
        'tent.modular.one' => [
            'id' => 'Satu ukuran asli :size; ukuran lebih besar adalah kelipatannya.',
            'en' => 'One original size, :size; larger sizes are multiples of it.',
        ],
        'tent.modular.many' => [
            'id' => 'Ukuran mengikuti kelipatan bay :size — :sizes, dan seterusnya.',
            'en' => 'Sizes follow the :size bay — :sizes, and so on.',
        ],
        'noTents' => [
            'id' => 'Belum ada tenda yang bisa dihitung — admin mengusulkan katalog.',
            'en' => 'No tent can be estimated yet — the admin proposes the catalogue.',
        ],
        'submit' => [
            'id' => 'Hitung estimasi',
            'en' => 'Calculate estimate',
        ],
        'reset' => [
            'id' => 'Reset',
            'en' => 'Reset',
        ],
        'result.empty' => [
            'id' => 'Masukkan jumlah tamu, pilih tata letak dan jenis tenda — perkiraan luas serta biayanya muncul di sini.',
            'en' => 'Enter a headcount and choose a layout and a tent type — the estimated area and cost appear here.',
        ],
        'result.area' => [
            'id' => 'Perkiraan luas',
            'en' => 'Estimated floor area',
        ],
        'result.size' => [
            'id' => 'Ukuran yang disarankan',
            'en' => 'Suggested size',
        ],
        'result.custom' => [
            'id' => '(ukuran khusus)',
            'en' => '(custom size)',
        ],
        'result.price' => [
            'id' => 'Perkiraan biaya',
            'en' => 'Estimated price',
        ],
        'result.perPerson' => [
            'id' => 'per tamu',
            'en' => 'per guest',
        ],
        'result.assumptions' => [
            'id' => 'Asumsi hitungan',
            'en' => 'Assumptions',
        ],
        'assumption.headcount' => [
            'id' => 'Jumlah tamu',
            'en' => 'Guests',
        ],
        'assumption.density' => [
            'id' => 'Kepadatan ruang',
            'en' => 'Space per guest',
        ],
        'assumption.needed' => [
            'id' => 'Luas minimum dibutuhkan',
            'en' => 'Floor area needed',
        ],
        'assumption.floor' => [
            'id' => 'Luas minimum',
            'en' => 'Minimum area',
        ],
        'assumption.rate' => [
            'id' => 'Tarif tenda',
            'en' => 'Tent rate',
        ],
        'result.disclaimer' => [
            'id' => 'Ini perkiraan untuk membantu perencanaan. Harga final ditetapkan melalui konsultasi setelah tim melihat lokasi dan kebutuhan acara.',
            'en' => 'This is an estimate to help with planning. The final price is set through consultation once the team has seen the venue and the event’s needs.',
        ],
        'result.book' => [
            'id' => 'Lanjut ke pemesanan',
            'en' => 'Continue to booking',
        ],
        'result.consult' => [
            'id' => 'Konsultasi',
            'en' => 'Consultation',
        ],
    ];

    /**
     * The tent options: approved items with a rate, each with its listed sizes.
     *
     * Only an item that carries both a rate and a readable size can be priced,
     * so an incomplete row is left out rather than offered with a blank price.
     *
     * @return list<array{nama: string, slug: string, harga_m2: int, module: int|null, packages: list<array{label: string, area: int}>, sizes: list<string>}>
     */
    private function tents(): array
    {
        $items = CatalogItem::disetujui()
            ->with('packages')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        $tents = [];

        foreach ($items as $item) {
            $rate = (int) $item->harga_m2;
            $packages = $this->packages($item);

            if ($rate < 1 || $packages === []) {
                continue;
            }

            $tents[] = [
                'nama' => $item->nama,
                'slug' => $item->slug,
                'harga_m2' => $rate,
                'module' => TentEstimator::module($packages),
                'packages' => $packages,
                'sizes' => array_map(static fn (array $package): string => $package['label'], $packages),
                // The same sizes in the display form the note uses — "10 × 10 m"
                // rather than the catalogue's compact tier label.
                'sizeLabels' => array_map(
                    static fn (array $package): string => str_replace('×', ' × ', (string) $package['label']).' m',
                    $packages,
                ),
            ];
        }

        return $tents;
    }

    /**
     * The item's listed sizes with their floor area, smallest first.
     *
     * @return list<array{label: string, area: int}>
     */
    private function packages(CatalogItem $item): array
    {
        $packages = [];

        foreach ($item->packages as $package) {
            /** @var CatalogPackage $package */
            $dimensions = TentEstimator::dimensions((string) $package->tier);

            if ($dimensions === null) {
                continue;
            }

            $packages[] = [
                'label' => (string) $package->tier,
                'area' => $dimensions[0] * $dimensions[1],
            ];
        }

        usort($packages, static fn (array $a, array $b): int => $a['area'] <=> $b['area']);

        return $packages;
    }

    /**
     * The headcount the query names, or null.
     *
     * A repeated/form-tampered query may hand over an array or a word; both
     * answer null here instead of reaching an arithmetic cast.
     */
    private function headcount(mixed $raw): ?int
    {
        if (! is_string($raw) && ! is_int($raw)) {
            return null;
        }

        if (! is_numeric($raw)) {
            return null;
        }

        $value = (int) $raw;

        return $value >= 1 && $value <= TentEstimator::MAX_HEADCOUNT ? $value : null;
    }

    /**
     * The layout the query names, or null when it is not one we calculate.
     */
    private function layout(mixed $raw): ?string
    {
        return is_string($raw) && in_array($raw, TentEstimator::LAYOUTS, true) ? $raw : null;
    }

    /**
     * The tent the query names, or null when the slug is unknown.
     *
     * @param  list<array{nama: string, slug: string, harga_m2: int, packages: list<array{label: string, area: int}>, sizes: list<string>}>  $tents
     * @return array{nama: string, slug: string, harga_m2: int, packages: list<array{label: string, area: int}>, sizes: list<string>}|null
     */
    private function tent(mixed $slug, array $tents): ?array
    {
        if (! is_string($slug)) {
            return null;
        }

        foreach ($tents as $tent) {
            if ($tent['slug'] === $slug) {
                return $tent;
            }
        }

        return null;
    }
}
