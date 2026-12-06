<?php

namespace App\Http\Controllers\Owner;

use App\Dashboard\Metrics;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Support\LegalStatus;
use App\Support\ReviewMode;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The Owner's dashboard — "Surat pernyataan" (concept/08-reports-audit.md:16-24,
 * concept/pages/owner-overview.md).
 *
 * One column, opened by a computed sentence rather than a card grid. An
 * average tells the Owner nothing on its own: a 60% whole-book ratio hides an
 * event at 107%, so the page leads with the sentence and follows with the
 * per-event comparison, the decisions, the exceptions, and two quiet strips.
 *
 * The screen is read-only and says so in its markup: **no `<form>`, no POST**.
 * Every actionable line is an anchor into a screen that owns the write. The
 * guard is the role itself, on the server, on every request — the module
 * capability grants `read` to four roles and cannot express "Owner alone".
 * The Web Manager is the one other reader, and it reads the screen in review
 * mode (`App\Support\ReviewMode`): the labels and the amounts are redacted
 * before the view is handed anything.
 *
 * Every figure comes from `App\Dashboard\Metrics`, the same aggregates the
 * staff and client dashboards read, so two screens can never disagree about
 * the same money. A rejected budget line is not a plan; `Metrics` enforces
 * that basis.
 */
class OwnerDashboardController extends Controller
{
    /**
     * The screen's bilingual copy: Indonesian first, English beneath.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'title' => ['id' => 'Ringkasan Owner', 'en' => 'Owner overview'],
        'signedIn' => ['id' => 'Masuk sebagai', 'en' => 'Signed in as'],
        'plan' => [
            'id' => 'Realisasi :spend dari rencana :plan.',
            'en' => 'Spending of :spend against a plan of :plan.',
        ],
        'meta' => [
            'id' => ':percent terserap · :pending keputusan menunggu Anda.',
            'en' => ':percent absorbed · :pending decisions awaiting you.',
        ],
        'perEvent' => [
            'id' => 'Rencana vs realisasi per event',
            'en' => 'Plan against spending, per event',
        ],
        'perEventNote' => [
            'id' => 'Batang adalah anggaran, isinya adalah realisasi. Event yang melampaui rencana ditandai Melebihi.',
            'en' => 'The track is the plan, the fill is the spending. An event over its plan is marked Melebihi.',
        ],
        'reportsLink' => ['id' => 'Laporan event', 'en' => 'Event reports'],
        'emptyEvents' => [
            'id' => 'Belum ada anggaran yang tercatat.',
            'en' => 'No budget has been recorded yet.',
        ],
        'decisions' => ['id' => 'Menunggu keputusan Anda', 'en' => 'Awaiting your decision'],
        'decisions.budgets' => ['id' => 'anggaran', 'en' => 'budgets'],
        'decisions.vendors' => ['id' => 'kerja sama vendor', 'en' => 'vendor agreements'],
        'decisions.content' => ['id' => 'usulan konten', 'en' => 'content proposals'],
        'open' => ['id' => 'Buka', 'en' => 'Open'],
        'exceptions' => ['id' => 'Perlu diperiksa', 'en' => 'Worth checking'],
        'exceptionRow' => [
            'id' => 'melebihi :amount',
            'en' => 'over by :amount',
        ],
        'allExceptions' => [
            'id' => 'Semua baris melebihi anggaran',
            'en' => 'Every line over its budget',
        ],
        'noExceptions' => [
            'id' => 'Tidak ada baris anggaran yang melewati batas.',
            'en' => 'No budget line has passed its limit.',
        ],
        'statusStrip' => ['id' => 'Status event', 'en' => 'Event status'],
        'spendStrip' => ['id' => 'Pengeluaran · 12 bulan', 'en' => 'Spending · 12 months'],
        'readOnly' => [
            'id' => 'Owner hanya membaca data ini, tidak mengubahnya.',
            'en' => 'The Owner only reads this data, they do not change it.',
        ],
        'event' => ['id' => 'Jumlah event', 'en' => 'Event count'],
        'vendor' => ['id' => 'Jumlah vendor', 'en' => 'Vendor count'],
        'budget' => ['id' => 'Total anggaran', 'en' => 'Total budget'],
        'spending' => ['id' => 'Total pengeluaran', 'en' => 'Total spending'],
        'pending' => ['id' => 'Menunggu persetujuan', 'en' => 'Pending approvals'],
        // The review-mode banner: Indonesian first, English beneath.
        'reviewBanner' => [
            'id' => 'Mode tinjauan — data disamarkan untuk analisis UI/UX.',
            'en' => 'Review mode — data is redacted for UI/UX analysis.',
        ],
    ];

    public function index(Request $request): View
    {
        $account = $request->user();

        // The guard runs first, on the server, on every request. The Owner
        // reads the screen as it is; a Web Manager may open it only in review
        // mode, where the data below is redacted before the view sees it.
        abort_unless($account?->role() === Role::Owner || ReviewMode::active($account), 403);

        $review = ReviewMode::for($account);

        $budget = Metrics::budget();
        $pending = Metrics::pending();
        $pendingTotal = $pending['budgets'] + $pending['vendors'] + $pending['content'];
        $percent = $budget->usagePercentTenths();

        $events = Metrics::budgetByEvent(6);
        $exceptions = Metrics::overspend(5);

        if ($review !== null) {
            // The names and the categories, in one call per block. The amounts
            // stay integers because they set the bars' lengths; every printed
            // figure goes through the masked `rupiah` formatter below.
            $events = $review->redactRows($events, ['name' => 'Event']);
            $exceptions = $review->redactRows($exceptions, ['event' => 'Event', 'category' => 'Kategori']);
        }

        return view('owner.dashboard', [
           'copy' => self::COPY,
           'title' => self::COPY['title'],
           'nav' => $this->nav(),
           'review' => $review !== null,
           // The launchpad: the Owner reads the legal-document state and the
           // role guide.
           'legalPending' => LegalStatus::isPending(),
           'helpRoute' => 'help.index',
            'figures' => [
                'events' => Metrics::eventStatusCounts(),
                'eventCount' => array_sum(Metrics::eventStatusCounts()),
                'vendorCount' => \App\Models\Vendor::query()->count(),
                'anggaran' => $budget->anggaran,
                'realisasi' => $budget->realisasi,
                'sisa' => $budget->sisa(),
                'percent' => $percent === null ? null : $percent / 10,
                'pendingTotal' => $pendingTotal,
            ],
            'pending' => $pending,
            'events' => $events,
            'exceptions' => $exceptions,
            'status' => Metrics::eventStatusCounts(),
            'spend' => Metrics::spendByMonth(12),
            // The one money formatter of the screen: review mode hands over
            // the masked call, so the page can print no real amount — not in
            // the text, not in an aria-label, not in the chart's fallback
            // table, not in the axis marks.
            'rupiah' => $review !== null
                ? static fn (?int $amount): string => ReviewMode::money($amount)
                : static fn (int $amount): string => Rupiah::format($amount),
            'moneyFormat' => $review !== null ? 'masked' : 'rupiah',
        ]);
    }

    /**
     * The nav row under the header: Persetujuan, Laporan, Audit.
     *
     * @return list<array{url: string, label: array{id: string, en: string}}>
     */
    private function nav(): array
    {
        return [
            ['url' => route('owner.approvals.index'), 'label' => ['id' => 'Persetujuan', 'en' => 'Approvals']],
            ['url' => route('reports.index'), 'label' => ['id' => 'Laporan', 'en' => 'Reports']],
            ['url' => route('owner.audit.index'), 'label' => ['id' => 'Audit', 'en' => 'Audit']],
        ];
    }
}
