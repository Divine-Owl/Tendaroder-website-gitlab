<?php

namespace App\Http\Controllers\Public;

use App\Models\Promotion;
use Illuminate\Http\Request;

/**
 * The promotions page (concept/pages/promotions.md).
 *
 * An editorial band: the title, the `potongan` fact as a small-caps line,
 * the period in caps and the state carrying its own text. The running
 * promotions come first; the ended ones stay listed and marked. There is no
 * countdown and no badge — the fact is written quietly.
 */
class PromotionController extends PublicController
{
    /**
     * The bilingual copy of the promotions page.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'title' => [
            'id' => 'Promosi',
            'en' => 'Promotions',
        ],
        'subline' => [
            'id' => 'Promo dan diskon yang sedang berlaku.',
            'en' => 'The promotions and discounts that are running.',
        ],
        'placeholder' => [
            'id' => 'Penawaran spesial untuk melengkapi acara Anda.',
            'en' => 'Special offers to complement your event.',
        ],
        'active' => [
            'id' => 'Aktif',
            'en' => 'Active',
        ],
        'ended' => [
            'id' => 'Berakhir',
            'en' => 'Ended',
        ],
        'period' => [
            'id' => 'Berlaku',
            'en' => 'Valid',
        ],
        'empty' => [
            'id' => 'Belum ada promo aktif.',
            'en' => 'No promotion is running yet.',
        ],
    ];

    /**
     * The promotions page.
     */
    public function index(Request $request)
    {
        $approved = Promotion::disetujui()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        // The running promotions come first; the ended ones stay listed and
        // are marked. The split is the model's own answer — no view compares
        // dates.
        $active = $approved->filter(fn (Promotion $promotion): bool => $promotion->isActive());
        $ended = $approved->reject(fn (Promotion $promotion): bool => $promotion->isActive());

        return $this->publicView('public.promotions', [
            'english' => self::COPY,
            'promotions' => $active->concat($ended)->values(),
            'title' => 'Promosi — PT Tenda Roder Indonesia',
            'description' => 'Promo dan diskon sewa tenda roder dan perlengkapan event PT Tenda Roder Indonesia.',
            'canonical' => route('promotions.index'),
        ]);
    }
}
