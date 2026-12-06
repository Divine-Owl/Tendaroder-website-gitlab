<?php

namespace App\Http\Controllers\Public;

use App\Support\TentEstimator;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The tent calculator (the "Kalkulator" page).
 *
 * A guest reads the same page as a signed-in customer: one headcount, one
 * layout, one tent type, and an estimate of the floor area, the size to
 * suggest and the price at that tent's rate. The inputs live in the query
 * string, so every estimate has a URL that can be shared or reopened, and the
 * page works with the form's own submit — the JS in `app.js` only saves a
 * click.
 *
 * The page never quotes: the last line of the result says the final price is
 * set through consultation, and the booking link carries the tent the visitor
 * chose (the only thing `BookingController::create()` reads from the query).
 *
 * The page and the homepage's embedded calculator section share their data
 * building and bilingual copy via BuildsCalculatorData; this controller only
 * hosts the standalone route.
 */
class CalculatorController extends PublicController
{
    use BuildsCalculatorData;

    /**
     * The calculator page — the form, and the estimate the query describes.
     */
    public function index(Request $request): View
    {
        $tents = $this->tents();

        $headcount = $this->headcount($request->query('tamu'));
        $layout = $this->layout($request->query('tata_letak'));
        $tent = $this->tent($request->query('tenda'), $tents);

        // An estimate needs all three inputs: a partial answer would describe
        // a tent nobody asked for.
        $estimate = $headcount === null || $layout === null || $tent === null
            ? null
            : TentEstimator::estimate($headcount, $layout, $tent['packages'], $tent['harga_m2'], $tent['module']);

        return $this->publicView('public.calculator', [
            'english' => self::CALCULATOR_COPY,
            'tents' => $tents,
            'headcount' => $headcount,
            'layout' => $layout,
            'selectedTent' => $tent['slug'] ?? null,
            'estimate' => $estimate,
            // `create()` reads one query parameter — the catalogue item's slug
            // — and nothing else, so the headcount stays in the page copy
            // rather than in a URL the form would ignore.
            'bookingUrl' => route('booking', $tent === null ? [] : ['item' => $tent['slug']]),
            'title' => 'Kalkulator Tenda — PT Tenda Roder Indonesia',
            'description' => 'Perkirakan ukuran dan biaya sewa tenda roder dari jumlah tamu, tata letak, dan jenis tenda.',
            'canonical' => route('calculator.index'),
        ]);
    }
}
