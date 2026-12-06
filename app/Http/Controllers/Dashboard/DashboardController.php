<?php

namespace App\Http\Controllers\Dashboard;

use App\Budget\BudgetSummary;
use App\Dashboard\Metrics;
use App\Enums\Module;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\User;
use App\Support\LegalStatus;
use App\Support\ReviewMode;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The Staff and Manager dashboard — the landing page after sign-in
 * (concept/03-account-system.md:11).
 *
 * The page is an action desk (docs/dashboard-options-2026-11-08.md, Option A):
 * the header, the cross-module navigation, the Today strip, the action queue,
 * the budget meter, the five nearest events, and the vendor pulse. No write
 * action: the page posts nothing, it only links.
 *
 * The gate is the role itself, on the server, on every request — the same
 * shape `client` uses: a guest goes to the sign-in screen, every
 * authenticated account that is not a Staff, a Manager or the Web Manager
 * gets 403, and the Web Manager only ever reads the page in review mode
 * (`App\Support\ReviewMode`), with the names and the money already redacted.
 *
 * Every block is permission-filtered through `read-module` — the one gate: a
 * Manager reads every module; a Staff account reads the modules its Manager
 * granted, with write implying read. No Owner data sits on this page: no
 * snapshot, no variance, no audit log, no one else's approvals.
 *
 * **One figure, one home.** The aggregates come from `App\Dashboard\Metrics`
 * and the budget arithmetic from `App\Budget\BudgetSummary`; the strip and the
 * queue are two renderings of the *same* `actions()` array, so they cannot
 * count the same queue twice and disagree.
 *
 * The dashboard's links are the only navigation on it — a hidden control is
 * never the authority: the whole surface is gatewayed, the links follow the
 * same gates.
 */
class DashboardController extends Controller
{
    /**
     * The dashboard's bilingual copy: one map, one key per unit, Indonesian
     * first and English beneath. The view reads the line it needs and never
     * compares a message string.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'title' => ['id' => 'Dashboard', 'en' => 'Dashboard'],
        // The header: the greeting, the role line, the Staff's sub-class.
        'greeting' => ['id' => 'Halo, ', 'en' => 'Hello, '],
        'role' => ['id' => 'Peran', 'en' => 'Role'],
        'subClass' => ['id' => 'Sub-kelas', 'en' => 'Sub-class'],
        // The module navigation: caps text links, one row.
        'navLabel' => ['id' => 'Navigasi modul', 'en' => 'Module navigation'],
        'navEvent' => ['id' => 'Event', 'en' => 'Event'],
        'navVendor' => ['id' => 'Vendor', 'en' => 'Vendor'],
        'navBudgeting' => ['id' => 'Budgeting', 'en' => 'Budgeting'],
        'navLaporan' => ['id' => 'Laporan', 'en' => 'Laporan'],
        'navKonten' => ['id' => 'Konten', 'en' => 'Konten'],
        // The Today strip: the figures of the day, one KPI each.
        'today' => ['id' => 'Hari ini', 'en' => 'Today'],
        'todayEvents' => ['id' => 'Event berlangsung hari ini', 'en' => 'Events live today'],
        // The action queue: each row a count and the link into its register.
        'queue' => ['id' => 'Antrean tindakan', 'en' => 'Action queue'],
        'queueInquiries' => ['id' => 'Pemesanan diajukan', 'en' => 'Inquiries pending'],
        'queueBudgets' => ['id' => 'Anggaran menunggu persetujuan', 'en' => 'Budgets pending'],
        'queueVendors' => ['id' => 'Vendor menunggu persetujuan', 'en' => 'Vendors pending approval'],
        'queueEmpty' => ['id' => 'Tidak ada yang menunggu.', 'en' => 'Nothing is pending.'],
        // The budget meter: the one chart of the page, plus its four figures.
        'budgetingCard' => ['id' => 'Ringkasan Anggaran', 'en' => 'Budgeting summary'],
        'budgetMeter' => ['id' => 'Pemakaian anggaran', 'en' => 'Budget usage'],
        'budgetAnggaran' => ['id' => 'Total anggaran', 'en' => 'Total budget'],
        'budgetRealisasi' => ['id' => 'Total realisasi', 'en' => 'Total realisation'],
        'budgetSisa' => ['id' => 'Sisa', 'en' => 'Remaining'],
        'budgetPersentase' => ['id' => 'Persentase', 'en' => 'Percentage'],
        // The five nearest events.
        'events' => ['id' => 'Event terdekat', 'en' => 'Nearest events'],
        'eventsSeeAll' => ['id' => 'Lihat semua', 'en' => 'See all'],
        'eventsView' => ['id' => 'Lihat', 'en' => 'View'],
        // The vendor pulse: the one vendor figure, with its register.
        'vendorPulse' => ['id' => 'Denyut vendor', 'en' => 'Vendor pulse'],
        'vendorSeeAll' => ['id' => 'Lihat vendor', 'en' => 'See vendors'],
        // The review-mode banner: Indonesian first, English beneath.
        'reviewBanner' => [
            'id' => 'Mode tinjauan — data disamarkan untuk analisis UI/UX.',
            'en' => 'Review mode — data is redacted for UI/UX analysis.',
        ],
    ];

    /**
     * The dashboard.
     */
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $account = $request->user();

        // Role landing wiring: send non-staff/manager roles to their own dashboard.
        if ($account?->role() === Role::Owner) {
            return redirect()->route('owner.dashboard');
        }
        if ($account?->role() === Role::Client) {
            return redirect()->route('client.dashboard');
        }
        if ($account?->role() === Role::Vendor) {
            return redirect()->route('vendor.dashboard');
        }

        // The gate is the role itself, on the server, on every request: a
        // hidden control is never the authority. The Web Manager is a third
        // allowed role, and it only ever reads the page in review mode.
        abort_unless(
            in_array($account?->role()->value, [Role::Staff->value, Role::Manager->value, Role::WebManager->value], true)
                || $account?->is_aio,
            403,
        );
        $review = ReviewMode::for($account);

        // One array, two renderings: the strip and the queue show the same
        // counts because they read the same rows, not because two queries
        // happen to agree.
        $actions = $this->actions($account);

        $events = $this->nearestEvents($account);

        if ($review !== null) {
            // The names leave the models here, before the view is handed them:
            // the same row keeps the same label for the whole page.
            foreach ($events as $event) {
                $event->setAttribute('nama_event', $review->labelFor('Event', (string) $event->nama_event));
            }
        }

        return view('dashboard', [
            'title' => self::COPY['title'],
            'copy' => self::COPY,
            'account' => $account,
            'review' => $review !== null,
            // The launchpad: the Manager sees the legal-document state and the
            // role guide; Staff see only the role guide.
            'legalPending' => $account->role() === Role::Manager ? LegalStatus::isPending() : false,
            'helpRoute' => 'help.index',
            'roleLine' => $this->roleLine($account),
            'subClassLine' => $this->subClassLine($account),
            'nav' => $this->nav($account),
            'strip' => $actions,
            'queue' => array_values(array_filter(
                $actions,
                static fn (array $row): bool => $row['queue'],
            )),
            'budget' => $this->budget($account),
            'events' => $events,
            'vendors' => $this->vendorCount($actions),
            // The one money formatter of the screen: review mode hands over
            // the masked call, so no amount prints anywhere on the page.
            'rupiah' => $review !== null
                ? static fn (?int $amount): string => ReviewMode::money($amount)
                : static fn (int $amount): string => Rupiah::format($amount),
            'moneyFormat' => $review !== null ? 'masked' : 'rupiah',
        ]);
    }

    /**
     * The module navigation, gate-filtered: one link per module the account
     * may read, plus the tap of the Laporan toggle for the account that holds
     * it.
     *
     * The Laporan link is not `read-module`: Laporan is its own toggle in
     * `izin_modul`, not a module key, so the route's gate runs there.
     *
     * @return list<array{route: string, label: array{id: string, en: string}}>
     */
    private function nav(User $account): array
    {
        $nav = [
            'events.index' => [
                'route' => 'events.index',
                'label' => self::COPY['navEvent'],
                'module' => Module::Event,
            ],
            'vendors.index' => [
                'route' => 'vendors.index',
                'label' => self::COPY['navVendor'],
                'module' => Module::Vendor,
            ],
            'budgets.index' => [
                'route' => 'budgets.index',
                'label' => self::COPY['navBudgeting'],
                'module' => Module::Budgeting,
            ],
            'reports.index' => [
                'route' => 'reports.index',
                'label' => self::COPY['navLaporan'],
                'module' => null,
            ],
            'content.index' => [
                'route' => 'content.index',
                'label' => self::COPY['navKonten'],
                'module' => Module::Content,
            ],
        ];

        return array_values(array_filter(
            $nav,
            static function (array $entry) use ($account): bool {
                if ($entry['module'] === null) {
                    // The toggle is not the module: it is the Laporan key.
                    return $account->reportAccess();
                }

                return Gate::allows('read-module', $entry['module']);
            },
        ));
    }

    /**
     * The action figures of the day: the one array the Today strip and the
     * action queue both render.
     *
     * Every entry carries its own count, its bilingual label, the register
     * that holds the rows (`url`) and whether it belongs in the queue: the
     * events of the day are a fact of the day, the three approval queues are
     * work. The entries follow the module's own read — the event module owns
     * the events and the orders, budgeting the budget lines, vendor the
     * vendor relations — so the page never names a register it may not open.
     *
     * The counts come from `Metrics::pending()` (the one home of the approval
     * queues) except the orders, which are the `Diajukan` orders of the order
     * register, and the events of the day, which are `Metrics`-free because
     * no other screen asks for them.
     *
     * @return list<array{key: string, count: int, label: array{id: string, en: string}, url: string, queue: bool}>
     */
    private function actions(User $account): array
    {
        $actions = [];

        if (Gate::allows('read-module', Module::Event)) {
            $actions[] = [
                'key' => 'eventsToday',
                'count' => Event::query()->where('tanggal_event', now()->toDateString())->count(),
                'label' => self::COPY['todayEvents'],
                'url' => route('events.index'),
                'queue' => false,
            ];

            // The order register's own waiting count — never the budget
            // queue, which counts a different table.
            $actions[] = [
                'key' => 'orders',
                'count' => Order::query()->where('status', OrderStatus::Diajukan->value)->count(),
                'label' => self::COPY['queueInquiries'],
                'url' => route('inquiries.index'),
                'queue' => true,
            ];
        }

        $budgeting = Gate::allows('read-module', Module::Budgeting);
        $vendors = Gate::allows('read-module', Module::Vendor);

        if (! $budgeting && ! $vendors) {
            return $actions;
        }

        $pending = Metrics::pending();

        if ($budgeting) {
            $actions[] = [
                'key' => 'budgets',
                'count' => $pending['budgets'],
                'label' => self::COPY['queueBudgets'],
                'url' => route('budgets.index'),
                'queue' => true,
            ];
        }

        if ($vendors) {
            $actions[] = [
                'key' => 'vendors',
                'count' => $pending['vendors'],
                'label' => self::COPY['queueVendors'],
                'url' => route('vendors.index'),
                'queue' => true,
            ];
        }

        return $actions;
    }

    /**
     * The budget meter's payload: the whole register's four figures through
     * the module's own arithmetic.
     *
     * `Metrics::budget()` delegates to `BudgetSummary::ofQuery()`, so this
     * block reads exactly what the register's header and the event's budget
     * tab read. `percent` is null when there is no plan to divide by — the
     * meter says "Belum ada rencana" rather than painting a 0% bar.
     *
     * @return array{anggaran: int, realisasi: int, sisa: int, percent: float|null, percentLabel: string, over: bool}|null
     */
    private function budget(User $account): ?array
    {
        if (! Gate::allows('read-module', Module::Budgeting)) {
            return null;
        }

        $summary = Metrics::budget();
        $tenths = $summary->usagePercentTenths();

        return [
            'anggaran' => $summary->anggaran,
            'realisasi' => $summary->realisasi,
            'sisa' => $summary->sisa(),
            'percent' => $tenths === null ? null : $tenths / 10,
            'percentLabel' => BudgetSummary::formatPercent($tenths),
            'over' => $summary->realisasi > $summary->anggaran,
        ];
    }

    /**
     * The vendor pulse's figure — the same row the strip and the queue carry,
     * so the three cannot disagree. Null when the module is unreadable: the
     * block is then absent, never zero-filled.
     */
    private function vendorCount(array $actions): ?int
    {
        foreach ($actions as $row) {
            if ($row['key'] === 'vendors') {
                return $row['count'];
            }
        }

        return null;
    }

    /**
     * The five closest events by `tanggal_event` — today and onward — with the
     * date, the name, the location and the status chip.
     *
     * A truncated presentation of the register, not a duplicate of its
     * filters or its pagination.
     *
     * @return Collection<int, Event>
     */
    private function nearestEvents(User $account): Collection
    {
        if (! Gate::allows('read-module', Module::Event)) {
            return new Collection;
        }

        return Event::query()
            ->where('tanggal_event', '>=', now()->toDateString())
            ->orderBy('tanggal_event')
            ->orderBy('id')
            ->limit(5)
            ->get(['id', 'nama_event', 'lokasi', 'tanggal_event', 'status_event']);
    }

    /**
     * The role line, with the label of the account's own role.
     *
     * @return array{id: string, en: string}
     */
    private function roleLine(User $account): array
    {
        $role = $account->role();
        $label = self::roleLabels()[$role->value];

        return [
            'id' => self::COPY['role']['id'].': '.$label['id'],
            'en' => self::COPY['role']['en'].': '.$label['en'],
        ];
    }

    /**
     * The Staff's sub-class, as a bilingual line: the sub-class is the
     * account's own permission signal.
     *
     * @return array{id: string, en: string}
     */
    private function subClassLine(User $account): ?array
    {
        $subClass = $account->staffSubclass();

        if ($subClass === null) {
            return null;
        }

        $label = self::subClassLabels()[$subClass->value];

        return [
            'id' => self::COPY['subClass']['id'].': '.$label['id'],
            'en' => self::COPY['subClass']['en'].': '.$label['en'],
        ];
    }

    /**
     * The role labels the pages show.
     *
     * @return array<string, array{id: string, en: string}>
     */
    private function roleLabels(): array
    {
        return [
            Role::Client->value => ['id' => 'Klien', 'en' => 'Client'],
            Role::Staff->value => ['id' => 'Staff', 'en' => 'Staff'],
            Role::Manager->value => ['id' => 'Manager', 'en' => 'Manager'],
            Role::Owner->value => ['id' => 'Pemilik', 'en' => 'Owner'],
            Role::WebManager->value => ['id' => 'Web Manager', 'en' => 'Web Manager'],
        ];
    }

    /**
     * The staff sub-class labels the pages show.
     *
     * @return array<string, array{id: string, en: string}>
     */
    private function subClassLabels(): array
    {
        return [
            StaffSubclass::AdminEvent->value => ['id' => 'Admin Event', 'en' => 'Admin Event'],
            StaffSubclass::Keuangan->value => ['id' => 'Keuangan', 'en' => 'Finance'],
            StaffSubclass::Marketing->value => ['id' => 'Marketing', 'en' => 'Marketing'],
        ];
    }
}
