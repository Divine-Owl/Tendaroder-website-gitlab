<?php

use App\Http\Controllers\Auth\InitialPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Budget\BudgetController;
use App\Http\Controllers\Budget\PengeluaranController;
use App\Http\Controllers\Client\ClientDashboardController;
use App\Http\Controllers\Content\ContentController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Event\EventController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Manager\AssignmentController;
use App\Http\Controllers\Manager\CatalogItemController;
use App\Http\Controllers\Manager\CategoryController;
use App\Http\Controllers\Manager\HeroController;
use App\Http\Controllers\Manager\LegalController;
use App\Http\Controllers\Manager\StaffController;
use App\Http\Controllers\Manager\TestimonialController as ManagerTestimonialController;
use App\Http\Controllers\Order\OrderController;
use App\Http\Controllers\Owner\ApprovalController;
use App\Http\Controllers\Owner\ManagerController;
use App\Http\Controllers\Owner\OwnerDashboardController;
use App\Http\Controllers\Owner\WebManagerController;
use App\Http\Controllers\Public\AreaController;
use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\Public\BookingController;
use App\Http\Controllers\Public\CalculatorController;
use App\Http\Controllers\Public\CatalogueController;
use App\Http\Controllers\Public\ConsultationController;
use App\Http\Controllers\Public\GalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\HelpController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PromotionController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\TestimonialController;
use App\Http\Controllers\Reports\AuditLogController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\Reports\OwnerReportController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Vendor\EventVendorController;
use App\Http\Controllers\Vendor\ItemController;
use App\Http\Controllers\Vendor\VendorController;
use App\Http\Controllers\Vendor\VendorPortalController;
use App\Http\Controllers\WebManager\AuditController;
use App\Http\Controllers\WebManager\ContentController as WebContentController;
use App\Http\Controllers\WebManager\DashboardController as WebDashboardController;
use App\Http\Controllers\WebManager\MaintenanceController;
use App\Http\Controllers\WebManager\MediaController;
use App\Http\Controllers\WebManager\SeoController;
use App\Http\Controllers\WebManager\SiteSettingController;
use App\Http\Controllers\WebManager\UserController;
use Illuminate\Support\Facades\Route;

// The sign-in route must stay named `login`: Laravel's `auth` middleware
// redirects unauthenticated visitors to route('login') by default.
//
// The sign-in POST is rate-limited per address: an attacker who knows a
// password may not try it without a limit. Every throttled route carries
// its own prefix, because the limiter's key is the address and the domain
// alone — without the prefix the routes would share one budget.
Route::get('/signin', [LoginController::class, 'show'])->name('login');
Route::post('/signin', [LoginController::class, 'store'])
    ->middleware('throttle:'.LoginController::SIGN_IN_REQUESTS_PER_MINUTE.',1,signin');

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Self-service profile settings (any authenticated account).
Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Client registration (concept/03-account-system.md) — public.
Route::get('/register', [RegisterController::class, 'show'])->name('register');
Route::post('/register', [RegisterController::class, 'store'])
    ->middleware('throttle:10,1,register');

// Role landing placeholders — content is Phase 2+ work
// (concept/03-account-system.md). Client — the Client's own dashboard
// (concept/pages/client-dashboard.md). The route is deliberately open on purpose, as the `/booking` route is:
// the gate is the controller itself, and it answers `401` to a guest and
// `403` to a signed-in account that is not a Client.
Route::get('/client', [ClientDashboardController::class, 'index'])->name('client.dashboard');
// The dashboard — the landing page for Staff and Manager (concept/03-account-system.md:11).
// The `auth` middleware sends a guest to the sign-in screen; the gate inside
// the controller answers 403 for an authenticated account that is not Staff
// or Manager.
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');
// The Owner's dashboard (concept/08-reports-audit.md:16-24): the read-only
// reporting surface that replaces the Phase 1 `landing` placeholder.
Route::get('/owner', [OwnerDashboardController::class, 'index'])
    ->middleware('auth')
    ->name('owner.dashboard');

// Manager — staff account administration (concept/pages/staff-management.md).
// The `auth` middleware sends a guest to the sign-in page; the gate inside
// the controller answers 403 for an authenticated account that is not a
// Manager.
Route::middleware('auth')->group(function (): void {
    Route::get('/manager/staff', [StaffController::class, 'index'])->name('manager.staff.index');

    // The form page and its submit share one name: both resolve to the same
    // URL, and the screen's four route names are fixed by the spec.
    Route::get('/manager/staff/create', [StaffController::class, 'create'])->name('manager.staff.create');
    Route::post('/manager/staff/create', [StaffController::class, 'store'])->name('manager.staff.create');

    Route::post('/manager/staff/{user}/revoke', [StaffController::class, 'revoke'])->name('manager.staff.revoke');
    Route::post('/manager/staff/{user}/reactivate', [StaffController::class, 'reactivate'])->name('manager.staff.reactivate');

    // The Ubah Izin screen: the form and its submit share the account, and
    // the gate inside the controller answers 403 for an account that is not
    // a Manager or a target that is not a Staff account.
    Route::get('/manager/staff/{user}/permissions', [StaffController::class, 'editPermissions'])->name('manager.staff.permissions.edit');
    Route::post('/manager/staff/{user}/permissions', [StaffController::class, 'updatePermissions'])->name('manager.staff.permissions.update');
});

// Manager — the catalogue's structure (owner decision 2026-11-09): the
// categories the public catalogue navigates by, and the items filed under
// them. The `manage-catalog` gate inside each controller answers 403 for
// every account but a Manager, on the screens and on the POSTs alike — the
// screens and their submits share one route name, the staff precedent.
Route::middleware('auth')->group(function (): void {
    Route::get('/manager/categories', [CategoryController::class, 'index'])->name('manager.categories.index');

    Route::get('/manager/categories/create', [CategoryController::class, 'create'])->name('manager.categories.create');
    Route::post('/manager/categories/create', [CategoryController::class, 'store'])->name('manager.categories.create');

    Route::get('/manager/categories/{category}/edit', [CategoryController::class, 'edit'])->name('manager.categories.edit');
    Route::post('/manager/categories/{category}', [CategoryController::class, 'update'])->name('manager.categories.update');

    // The deactivation is a plain POST: the specification asks for a
    // confirmation screen on the event delete and on nothing else.
    Route::post('/manager/categories/{category}/delete', [CategoryController::class, 'destroy'])->name('manager.categories.destroy');

    Route::get('/manager/items', [CatalogItemController::class, 'index'])->name('manager.items.index');

    // The Manager's order-confirmation screen (owner decision 2026-11-09):
    // the read-only parity of the vendor portal's assignment UI. The gate is
    // the vendor module's read, so a Manager (who holds every module) passes
    // and a Staff account without the vendor module gets 403. There is no
    // POST: the Manager monitors the two status chips and never answers as
    // the vendor or decides as the Owner.
    Route::get('/manager/assignments', [AssignmentController::class, 'index'])->name('manager.assignments.index');

    // `/manager/items/create` is declared before the parameterised POST on
    // purpose: Laravel matches in declaration order, so a later
    // `POST /manager/items/{item}` would otherwise capture the literal
    // `create` as an item id.
    Route::get('/manager/items/create', [CatalogItemController::class, 'create'])->name('manager.items.create');
    Route::post('/manager/items/create', [CatalogItemController::class, 'store'])->name('manager.items.create');

    Route::get('/manager/items/{item}/edit', [CatalogItemController::class, 'edit'])->name('manager.items.edit');
    Route::post('/manager/items/{item}', [CatalogItemController::class, 'update'])->name('manager.items.update');

    Route::post('/manager/items/{item}/delete', [CatalogItemController::class, 'destroy'])->name('manager.items.destroy');

    // The Manager is the highest authority on catalogue items: the two
    // decisions act on a pending row, and the gate inside the controller
    // answers 403 to every account but a Manager, exactly as the screens do.
    Route::post('/manager/items/{item}/approve', [CatalogItemController::class, 'approve'])->name('manager.items.approve');
    Route::post('/manager/items/{item}/reject', [CatalogItemController::class, 'reject'])->name('manager.items.reject');

    // The site's legal documents (terms, privacy, license). The Owner and
    // the Manager both write them (the `manage-legal` gate inside the
    // controller answers 403 to every other role), so the routes live under
    // the Manager group but the controller is shared.
    Route::get('/manager/legal/{docType}/edit', [LegalController::class, 'edit'])->name('manager.legal.edit');
    Route::post('/manager/legal/{docType}', [LegalController::class, 'update'])->name('manager.legal.update');

    // The hero photo (owner decision 2026-11-09): the Manager picks the
    // homepage hero from the media library here; the Web Manager reaches the
    // same setting through the full site configuration.
    Route::get('/manager/hero', [HeroController::class, 'edit'])->name('manager.hero.edit');
    Route::post('/manager/hero', [HeroController::class, 'update'])->name('manager.hero.update');

    // The Manager's testimonials (owner decision 2026-11-09): the Manager
    // curates the reviews on the public page — add, edit, post, pull back and
    // archive. The `write-module` gate inside the controller answers 403 to
    // every account but a Manager holding the Content module's write.
    Route::get('/manager/testimonials', [ManagerTestimonialController::class, 'index'])->name('manager.testimonials.index');
    Route::get('/manager/testimonials/create', [ManagerTestimonialController::class, 'create'])->name('manager.testimonials.create');
    Route::post('/manager/testimonials/create', [ManagerTestimonialController::class, 'store'])->name('manager.testimonials.create');
    Route::get('/manager/testimonials/{testimonial}/edit', [ManagerTestimonialController::class, 'edit'])->name('manager.testimonials.edit');
    Route::post('/manager/testimonials/{testimonial}', [ManagerTestimonialController::class, 'update'])->name('manager.testimonials.update');
    Route::post('/manager/testimonials/{testimonial}/post', [ManagerTestimonialController::class, 'post'])->name('manager.testimonials.post');
    Route::post('/manager/testimonials/{testimonial}/unpost', [ManagerTestimonialController::class, 'unpost'])->name('manager.testimonials.unpost');
    Route::post('/manager/testimonials/{testimonial}/archive', [ManagerTestimonialController::class, 'archive'])->name('manager.testimonials.archive');
});

// Owner — manager-account administration (concept/03-account-system.md).
// The `auth` middleware sends a guest to the sign-in page; the gate inside
// the controller answers 403 for an authenticated account that is not an
// Owner, and for a target that is not a Manager account.
Route::middleware('auth')->group(function (): void {
    Route::get('/owner/managers', [ManagerController::class, 'index'])->name('owner.managers.index');

    // The form page and its submit share one name: both resolve to the same
    // URL, and the screen's four route names are fixed by the spec.
    Route::get('/owner/managers/create', [ManagerController::class, 'create'])->name('owner.managers.create');
    Route::post('/owner/managers/create', [ManagerController::class, 'store'])->name('owner.managers.create');

    Route::post('/owner/managers/{user}/revoke', [ManagerController::class, 'revoke'])->name('owner.managers.revoke');
    Route::post('/owner/managers/{user}/reactivate', [ManagerController::class, 'reactivate'])->name('owner.managers.reactivate');
});

// Owner — the single Web Manager slot (concept/03-account-system.md).
// The `auth` middleware sends a guest to the sign-in page; the gate inside
// the controller answers 403 for an authenticated account that is not an
// Owner, and for a target that is not the Web Manager account.
Route::middleware('auth')->group(function (): void {
    Route::get('/owner/web-manager', [WebManagerController::class, 'index'])->name('owner.web-manager.index');

    // The form page and its submit share one name: both resolve to the same
    // URL.
    Route::get('/owner/web-manager/create', [WebManagerController::class, 'create'])->name('owner.web-manager.create');
    Route::post('/owner/web-manager/create', [WebManagerController::class, 'store'])->name('owner.web-manager.create');

    Route::post('/owner/web-manager/{user}/revoke', [WebManagerController::class, 'revoke'])->name('owner.web-manager.revoke');
    Route::post('/owner/web-manager/{user}/reset-two-factor', [WebManagerController::class, 'resetTwoFactor'])->name('owner.web-manager.reset-two-factor');
});

// Event — the operational module's entry screen (concept/05-event-management.md).
// The `auth` middleware sends a guest to the sign-in page; the gate inside the
// controller answers 403 for an authenticated account without read capability —
// a Client, or a Staff account whose Manager has not granted the event module.
Route::middleware('auth')->group(function (): void {
    Route::get('/events', [EventController::class, 'index'])->name('events.index');

    // The form page and its submit. `/events/create` is declared before the
    // parameterised routes on purpose: Laravel matches in declaration order,
    // so a later `POST /events/{event}` would otherwise capture the literal
    // `create` as an event id.
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events/create', [EventController::class, 'store'])->name('events.store');

    // The edit form and its submit. The gate inside the controller answers
    // 403 for an account without the event write capability, on the screens
    // and on the POSTs alike: a hidden control is never the authority.
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::post('/events/{event}', [EventController::class, 'update'])->name('events.update');

    // The delete asks for confirmation: the GET opens the screen that names the
    // event and states what the delete does, and the POST performs it. The GET
    // never deletes anything on its own.
    Route::get('/events/{event}/delete', [EventController::class, 'confirmDelete'])->name('events.delete');
    Route::post('/events/{event}/delete', [EventController::class, 'destroy'])->name('events.destroy');

    // The detail screen and the needs it shows. `/events/create` is already
    // declared above, so the parameterised show route cannot capture it. The
    // needs are nested under their event: a need belongs to one event, and a
    // need of another event is not a resource of this route at all.
    Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    Route::get('/events/{event}/kebutuhan/create', [EventController::class, 'createKebutuhan'])->name('events.kebutuhan.create');
    Route::post('/events/{event}/kebutuhan', [EventController::class, 'storeKebutuhan'])->name('events.kebutuhan.store');
    // `create` is declared before `{kebutuhan}/edit`: Laravel matches in
    // declaration order, so a later parameterised route would otherwise
    // capture the literal `create` as a need id.
    Route::get('/events/{event}/kebutuhan/{kebutuhan}/edit', [EventController::class, 'editKebutuhan'])->name('events.kebutuhan.edit');
    Route::post('/events/{event}/kebutuhan/{kebutuhan}', [EventController::class, 'updateKebutuhan'])->name('events.kebutuhan.update');
    Route::post('/events/{event}/kebutuhan/{kebutuhan}/delete', [EventController::class, 'destroyKebutuhan'])->name('events.kebutuhan.destroy');

    // The event-vendor relation: the event detail's third thing, appended after
    // the need routes. `/events/{event}/vendor/create` is four segments and
    // `/events/{event}/vendor/{eventVendor}/edit` is five, so the literal-`create`-
    // captured-by-a-parameter trap of the need routes cannot bite here —
    // declaring create first is habit, not necessity.
    Route::get('/events/{event}/vendor/create', [EventVendorController::class, 'create'])->name('events.vendor.create');
    Route::post('/events/{event}/vendor', [EventVendorController::class, 'store'])->name('events.vendor.store');

    Route::get('/events/{event}/vendor/{eventVendor}/edit', [EventVendorController::class, 'edit'])->name('events.vendor.edit');
    Route::post('/events/{event}/vendor/{eventVendor}', [EventVendorController::class, 'update'])->name('events.vendor.update');

    // A link needs no confirmation screen: the specification asks for one on
    // the event delete only, and the need delete set the plain-POST precedent.
    Route::post('/events/{event}/vendor/{eventVendor}/delete', [EventVendorController::class, 'destroy'])->name('events.vendor.destroy');
});

// The order queue — every Client booking and consultation, the staff register
// (concept/pages/inquiry-management.md). The auth middleware sends a guest to
// the sign-in page; the gate inside the controller answers 403 for an
// authenticated account without read capability.
Route::middleware('auth')->group(function (): void {
    Route::get('/inquiries', [OrderController::class, 'index'])->name('inquiries.index');
    Route::get('/inquiries/{order}', [OrderController::class, 'show'])->name('inquiries.show');
    Route::post('/inquiries/{order}/confirm', [OrderController::class, 'confirm'])->name('inquiries.confirm');
    Route::post('/inquiries/{order}/reject', [OrderController::class, 'reject'])->name('inquiries.reject');
    Route::post('/inquiries/{order}/create-event', [OrderController::class, 'createEvent'])->name('inquiries.create-event');
    Route::post('/inquiries/{order}/complete', [OrderController::class, 'complete'])->name('inquiries.complete');
    Route::post('/inquiries/{order}/notes', [OrderController::class, 'notes'])->name('inquiries.notes');
});

// The second factor of the Web Manager account (concept/03-account-system.md).
// These routes are open on purpose: the account is not authenticated before
// its code is accepted, so the `auth` middleware would send the visitor
// away. The pending state — the intended user's id — is what guards them.
//
// The enrolment and the challenge are rate-limited: a six-digit code is a
// small space, and a handful of guesses a minute is all a visitor may spend
// on it. Each route carries its own prefix, so the two budgets are counted
// apart.
Route::get('/two-factor/enrol', [TwoFactorController::class, 'enrol'])->name('auth.two-factor.enrol');
Route::post('/two-factor/enrol', [TwoFactorController::class, 'confirmEnrolment'])
    ->middleware('throttle:'.TwoFactorController::REQUESTS_PER_MINUTE.',1,two-factor-enrol')
    ->name('auth.two-factor.enrol');

// The challenge is rate-limited: a six-digit code is a small space, and a
// handful of guesses a minute is all a visitor may spend on it.
Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('auth.two-factor.challenge');
Route::post('/two-factor/challenge', [TwoFactorController::class, 'verifyChallenge'])
    ->middleware('throttle:'.TwoFactorController::REQUESTS_PER_MINUTE.',1,two-factor-challenge')
    ->name('auth.two-factor.challenge');

// Vendor — the vendor register and its event relations
// (concept/06-vendor-management.md). The `auth` middleware sends a guest to
// the sign-in page; the gate inside the controller answers 403 for an
// authenticated account without read capability — a Client, or a Staff
// account whose Manager has not granted the vendor module.
Route::middleware('auth')->group(function (): void {
    Route::get('/vendors', [VendorController::class, 'index'])->name('vendors.index');

    // `/vendors/create` is declared before the parameterised route on purpose:
    // Laravel matches in declaration order, so a later `POST /vendors/{vendor}`
    // would otherwise capture the literal `create` as a vendor id.
    Route::get('/vendors/create', [VendorController::class, 'create'])->name('vendors.create');
    Route::post('/vendors/create', [VendorController::class, 'store'])->name('vendors.store');

    Route::get('/vendors/{vendor}', [VendorController::class, 'show'])->name('vendors.show');

    Route::get('/vendors/{vendor}/edit', [VendorController::class, 'edit'])->name('vendors.edit');
    Route::post('/vendors/{vendor}', [VendorController::class, 'update'])->name('vendors.update');

    // The delete is a plain POST: the specification asks for a confirmation on
    // the event delete and on nothing else, and the need delete set the precedent.
    Route::post('/vendors/{vendor}/delete', [VendorController::class, 'destroy'])->name('vendors.destroy');

    // The vendor's own account (owner decision 2026-11-09): a vendor is a
    // record *and* a user, so the assignment lands in the vendor's own portal
    // instead of being relayed by WhatsApp or email. Creating, revoking and
    // reactivating is staff administration — the `manage-staff` gate inside
    // each action answers 403 to every account but a Manager.
    Route::post('/vendors/{vendor}/akun', [VendorController::class, 'storeAccount'])->name('vendor.akun.store');
    Route::post('/vendors/{vendor}/akun/revoke', [VendorController::class, 'revokeAccount'])->name('vendor.akun.revoke');
    Route::post('/vendors/{vendor}/akun/reactivate', [VendorController::class, 'reactivateAccount'])->name('vendor.akun.reactivate');
});

// Vendor portal — the vendor's own screen (`/vendor`), the one surface a
// Vendor account may reach. The `auth` middleware sends a guest to the sign-in
// page; the guard inside the controller answers 403 to every account that is
// not a Vendor with a vendor record behind it. The two POSTs act on one
// assignment, and both refuse a row that belongs to another vendor.
Route::middleware('auth')->group(function (): void {
    Route::get('/vendor', [VendorPortalController::class, 'index'])->name('vendor.dashboard');

    Route::post('/vendor/penugasan/{penugasan}/konfirmasi', [VendorPortalController::class, 'konfirmasi'])->name('vendor.penugasan.konfirmasi');
    Route::post('/vendor/penugasan/{penugasan}/tolak', [VendorPortalController::class, 'tolak'])->name('vendor.penugasan.tolak');

    // The vendor's own catalogue items (owner decision 2026-11-09): the
    // catalogue is vendor-owned, so a vendor files and edits the items it
    // supplies from its own portal. Every action is scoped to its vendor
    // record — a row belonging to another vendor answers 404, because the
    // lookup never offers it.
    Route::get('/vendor/items', [ItemController::class, 'index'])->name('vendor.items.index');

    // `/vendor/items/create` is declared before the parameterised POST:
    // Laravel matches in declaration order, so a later
    // `POST /vendor/items/{item}` would otherwise capture the literal
    // `create` as an item id.
    Route::get('/vendor/items/create', [ItemController::class, 'create'])->name('vendor.items.create');
    Route::post('/vendor/items/create', [ItemController::class, 'store'])->name('vendor.items.create');

    Route::get('/vendor/items/{item}/edit', [ItemController::class, 'edit'])->name('vendor.items.edit');
    Route::post('/vendor/items/{item}', [ItemController::class, 'update'])->name('vendor.items.update');

    Route::post('/vendor/items/{item}/delete', [ItemController::class, 'destroy'])->name('vendor.items.destroy');
});

// Owner — the approval center (concept/08-reports-audit.md, Phase 3 builds the
// vendor cooperation queue; Phase 4 extends the same screen with the budget
// queue). The `auth` middleware sends a guest to the sign-in page; the `approve`
// gate answers 403 for every account but the Owner, on the screen and on both
// POSTs alike.
Route::middleware('auth')->group(function (): void {
    Route::get('/owner/approvals', [ApprovalController::class, 'index'])->name('owner.approvals.index');

    Route::post('/owner/approvals/vendor/{eventVendor}/approve', [ApprovalController::class, 'approve'])->name('owner.approvals.vendor.approve');
    Route::post('/owner/approvals/vendor/{eventVendor}/reject', [ApprovalController::class, 'reject'])->name('owner.approvals.vendor.reject');

    // Phase 4 appends the budget queue's two routes to this same group.
});

// Budget — the budgeting module's register and its form
// (concept/07-budgeting.md:26-45). The `auth` middleware sends a guest to the
// sign-in page; the gate inside the controller answers 403 for an authenticated
// account without budgeting read/write capability.
Route::middleware('auth')->group(function (): void {
    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');

    // `/budgets/create` is declared before the parameterised routes: Laravel
    // matches in declaration order, so a later route would capture the literal
    // `create` as a budget id.
    Route::get('/budgets/create', [BudgetController::class, 'create'])->name('budgets.create');
    Route::post('/budgets/create', [BudgetController::class, 'store'])->name('budgets.store');

    Route::get('/budgets/{budget}/edit', [BudgetController::class, 'edit'])->name('budgets.edit');
    Route::post('/budgets/{budget}', [BudgetController::class, 'update'])->name('budgets.update');

    // The deactivation is a plain POST: the specification asks for a
    // confirmation screen on the event delete only.
    Route::post('/budgets/{budget}/delete', [BudgetController::class, 'destroy'])->name('budgets.destroy');

    // Manager — accept a staff-submitted budget line. The controller's own
    // role gate answers 403 for anyone but a Manager (or the Owner), so the
    // routing layer only needs auth; the route name is manager-scoped.
    Route::post('/manager/budgets/{budget}/approve', [BudgetController::class, 'approve'])->name('manager.budgets.approve');
});

// Budget — an expenditure is a resource of one budget line
// (concept/pages/budgeting.md:32-41). Nesting the expenditure under its line
// makes a crafted pair a 404, the shape `events.kebutuhan.*` already uses.
Route::middleware('auth')->group(function (): void {
    // `create` is declared before `{pengeluaran}`: Laravel matches in
    // declaration order, so a later route would capture the literal `create`.
    Route::get('/budgets/{budget}/pengeluaran/create', [PengeluaranController::class, 'create'])->name('budgets.pengeluaran.create');
    Route::post('/budgets/{budget}/pengeluaran/create', [PengeluaranController::class, 'store'])->name('budgets.pengeluaran.store');

    Route::get('/budgets/{budget}/pengeluaran/{pengeluaran}/edit', [PengeluaranController::class, 'edit'])->name('budgets.pengeluaran.edit');
    Route::post('/budgets/{budget}/pengeluaran/{pengeluaran}', [PengeluaranController::class, 'update'])->name('budgets.pengeluaran.update');

    // The deactivation is a plain POST: the specification asks for a
    // confirmation screen on the event only.
    Route::post('/budgets/{budget}/pengeluaran/{pengeluaran}/delete', [PengeluaranController::class, 'destroy'])->name('budgets.pengeluaran.destroy');
});

// Owner — the approval center's budget queue (Phase 4 extends the screen Phase
// 3 built; the vendor routes above are Phase 3's and are not touched).
Route::middleware('auth')->group(function (): void {
    Route::post('/owner/approvals/budget/{budget}/approve', [ApprovalController::class, 'budgetApprove'])->name('owner.approvals.budget.approve');
    Route::post('/owner/approvals/budget/{budget}/reject', [ApprovalController::class, 'budgetReject'])->name('owner.approvals.budget.reject');

    // Phase 5 appends the content queue's two routes to this same group:
    // the approve and the reject of the proposals the workspace proposes.
    Route::post('/owner/approvals/content/{type}/{id}/approve', [ApprovalController::class, 'contentApprove'])->name('owner.approvals.content.approve');
    Route::post('/owner/approvals/content/{type}/{id}/reject', [ApprovalController::class, 'contentReject'])->name('owner.approvals.content.reject');
});

// Reports & audit — the read-only screens (concept/08-reports-audit.md).
// The `auth` middleware sends a guest to the sign-in screen; the gate inside
// the controller answers 403 for an account without the report's module.
Route::middleware('auth')->group(function (): void {
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // The Owner's reading of the same three reports: the frozen figures and the
    // variance (concept/08-reports-audit.md:58-70). Owner-only: the module
    // capability grants every operational role `read`, so the guard is the role.
    Route::get('/owner/reports', [OwnerReportController::class, 'index'])->name('owner.reports.index');

    // The print view of the report the query string names — the same filters,
    // the whole filtered set (concept/pages/reports.md:63-67).
    Route::get('/reports/print', [ReportController::class, 'printView'])->name('reports.print');
    Route::get('/reports/export.csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');

    // The Owner's print view: the frozen figures and the variance, with
    // `?format=pdf` switching the heading to the PDF instruction.
    Route::get('/owner/reports/print', [OwnerReportController::class, 'printView'])->name('owner.reports.print');
    Route::get('/owner/reports/export.csv', [OwnerReportController::class, 'exportCsv'])->name('owner.reports.export.csv');

    // The append-only audit log, Owner-only (concept/08-reports-audit.md:96-115).
    // Read-only by construction: there is no other verb on this path.
    Route::get('/owner/audit', [AuditLogController::class, 'index'])->name('owner.audit.index');
});

// Web Manager — the platform's screens (concept/pages/web-manager.md).
// Two gates on every action: `managePlatform` (the platform role) and the
// Content module's read/write (the ability). The `auth` middleware sends a
// guest to the sign-in page; the gates answer 403 for an authenticated
// account that is not the platform role.
Route::middleware('auth')->group(function (): void {
    Route::get('/admin', [WebDashboardController::class, 'index'])->name('admin.dashboard');

    Route::get('/admin/media', [MediaController::class, 'index'])->name('admin.media.index');
    Route::get('/admin/media/create', [MediaController::class, 'create'])->name('admin.media.create');
    Route::post('/admin/media', [MediaController::class, 'store'])->name('admin.media.store');

    Route::get('/admin/media/{media}', [MediaController::class, 'show'])->name('admin.media.show');
    Route::get('/admin/media/{media}/edit', [MediaController::class, 'edit'])->name('admin.media.edit');
    Route::post('/admin/media/{media}', [MediaController::class, 'update'])->name('admin.media.update');

    Route::get('/admin/media/{media}/replace', [MediaController::class, 'replaceForm'])->name('admin.media.replace');
    Route::post('/admin/media/{media}/replace', [MediaController::class, 'replace'])->name('admin.media.replace');

    Route::get('/admin/media/{media}/delete', [MediaController::class, 'confirmDelete'])->name('admin.media.delete');
    Route::post('/admin/media/{media}/delete', [MediaController::class, 'destroy'])->name('admin.media.destroy');

    // The content editor — the site's own service-area pages and blog
    // articles (concept/pages/web-manager.md:104-117). `/admin/content/create`
    // is declared before the parameterised route on purpose: Laravel matches
    // in declaration order, so a later `/admin/content/{konten}` would
    // otherwise capture the literal `create` as a content id.
    Route::get('/admin/content', [WebContentController::class, 'index'])->name('admin.content.index');
    Route::get('/admin/content/create', [WebContentController::class, 'create'])->name('admin.content.create');
    Route::post('/admin/content', [WebContentController::class, 'store'])->name('admin.content.store');

    Route::get('/admin/content/{konten}', [WebContentController::class, 'show'])->name('admin.content.show');
    Route::get('/admin/content/{konten}/edit', [WebContentController::class, 'edit'])->name('admin.content.edit');
    Route::post('/admin/content/{konten}', [WebContentController::class, 'update'])->name('admin.content.update');

    // The change history and the restore: the history is the row's own
    // `ubah` audit rows, and a restore writes a new one (ruling R5).
    Route::get('/admin/content/{konten}/history', [WebContentController::class, 'history'])->name('admin.content.history');
    Route::post('/admin/content/{konten}/restore/{log}', [WebContentController::class, 'restore'])->name('admin.content.restore');

    // The delete asks for confirmation: the GET opens the screen that names
    // the page, and the POST performs it.
    Route::get('/admin/content/{konten}/delete', [WebContentController::class, 'confirmDelete'])->name('admin.content.delete');
    Route::post('/admin/content/{konten}/delete', [WebContentController::class, 'destroy'])->name('admin.content.destroy');

    // The site configuration (concept/pages/web-manager.md:131-149).
    Route::get('/admin/site', [SiteSettingController::class, 'edit'])->name('admin.site');
    Route::post('/admin/site', [SiteSettingController::class, 'update'])->name('admin.site.update');

    // The technical SEO (concept/12-seo-content.md:95-117): robots.txt, the
    // sitemap and the 301 map of the old site.
    Route::get('/admin/seo', [SeoController::class, 'index'])->name('admin.seo.index');
    Route::post('/admin/seo/robots', [SeoController::class, 'updateRobots'])->name('admin.seo.robots');

    Route::get('/admin/seo/redirects', [SeoController::class, 'redirects'])->name('admin.seo.redirects.index');
    Route::get('/admin/seo/redirects/create', [SeoController::class, 'createRedirect'])->name('admin.seo.redirects.create');
    Route::get('/admin/seo/redirects/edit', [SeoController::class, 'editRedirect'])->name('admin.seo.redirects.edit');
    Route::post('/admin/seo/redirects', [SeoController::class, 'storeRedirect'])->name('admin.seo.redirects.store');
    Route::post('/admin/seo/redirects/update', [SeoController::class, 'updateRedirect'])->name('admin.seo.redirects.update');
    Route::post('/admin/seo/redirects/delete', [SeoController::class, 'destroyRedirect'])->name('admin.seo.redirects.destroy');
    Route::post('/admin/seo/redirects/import', [SeoController::class, 'importRedirects'])->name('admin.seo.redirects.import');
    Route::get('/admin/seo/redirects/export', [SeoController::class, 'exportRedirects'])->name('admin.seo.redirects.export');

    // The account screens (concept/pages/web-manager.md:119-129). The gate
    // inside the controller answers 403 for an account that is not the
    // platform role, and for a target that is neither a Client, a Staff nor
    // a Manager account.
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::get('/admin/users/create', [UserController::class, 'create'])->name('admin.users.create');
    Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store');

    Route::get('/admin/users/{user}/permissions', [UserController::class, 'editPermissions'])->name('admin.users.permissions.edit');
    Route::post('/admin/users/{user}/permissions', [UserController::class, 'updatePermissions'])->name('admin.users.permissions.update');

    Route::get('/admin/users/{user}/password', [UserController::class, 'showReset'])->name('admin.users.password.edit');
    Route::post('/admin/users/{user}/password', [UserController::class, 'resetPassword'])->name('admin.users.password.update');

    Route::post('/admin/users/{user}/revoke', [UserController::class, 'revoke'])->name('admin.users.revoke');
    Route::post('/admin/users/{user}/reactivate', [UserController::class, 'reactivate'])->name('admin.users.reactivate');

    // The maintenance screen (concept/pages/web-manager.md:151-166): the
    // cache, the backup and its history, the three integrity checks, the
    // JSON export and the maintenance mode. Every POST writes its own audit
    // row in the same transaction as the change it describes.
    Route::get('/admin/maintenance', [MaintenanceController::class, 'index'])->name('admin.maintenance.index');
    Route::post('/admin/maintenance/cache', [MaintenanceController::class, 'clearCache'])->name('admin.maintenance.cache');
    Route::post('/admin/maintenance/backup', [MaintenanceController::class, 'backup'])->name('admin.maintenance.backup');
    Route::post('/admin/maintenance/export', [MaintenanceController::class, 'export'])->name('admin.maintenance.export');
    Route::post('/admin/maintenance/mode', [MaintenanceController::class, 'toggleMode'])->name('admin.maintenance.mode');

    // The audit register (concept/pages/web-manager.md:168-174). It is
    // read-only, and the guarantee lives in the routing layer: there is no
    // POST route under `/admin/audit` at all, so a POST answers 405.
    Route::get('/admin/audit', [AuditController::class, 'index'])->name('admin.audit.index');
});

// The temporary first password (concept/pages/web-manager.md:123). The
// account that uses these routes is a Client, a Staff member or a Manager —
// never the Web Manager — so they sit outside the `/admin` group.
Route::middleware('auth')->group(function (): void {
    Route::get('/password/awal', [InitialPasswordController::class, 'edit'])->name('password.awal.edit');
    Route::post('/password/awal', [InitialPasswordController::class, 'update'])->name('password.awal.update');
});

// Technical SEO (concept/12-seo-content.md:95-117) — public, no auth.
// A crawler is not a signed-in account, so both endpoints are open.
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('seo.robots');
// Public — the read pages of the public register (concept/04-public-site.md).
// Every route is a GET, every route is named, and every page reads approved
// content only: nothing on them mutates.
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/catalogue', [CatalogueController::class, 'index'])->name('catalogue.index');

// The tent calculator — a GET, because the estimate lives in the query string
// and a shared link has to reopen the same answer.
Route::get('/kalkulator', [CalculatorController::class, 'index'])->name('calculator.index');
Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/gallery/{album}', [GalleryController::class, 'show'])->name('gallery.show')->whereNumber('album');
Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
Route::get('/testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/permits', [PageController::class, 'permits'])->name('permits');
Route::get('/how', [PageController::class, 'how'])->name('how');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');

// The per-role help center (owner decision 2026-11-09): a signed-in account
// visits the guide written for its own role. A guest is sent to the sign-in
// screen.
Route::middleware('auth')->group(function (): void {
    Route::get('/bantuan', [HelpController::class, 'index'])->name('help.index');
    Route::get('/bantuan/{article}', [HelpController::class, 'show'])->name('help.show')->whereNumber('article');
});
Route::get('/areas', [AreaController::class, 'index'])->name('areas.index');
Route::get('/areas/{slug}', [AreaController::class, 'show'])->name('areas.show')->where('slug', '[a-z0-9\-]+');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show')->where('slug', '[a-z0-9\-]+');

// The theme preference (dark/light) as a cookie: the public toggle is a
// plain no-JS link (`?theme=dark|light`) — not a form, so the pages that
// promise "no form" (booking/consultation gates) keep that promise — and
// the internal register's JS fallback calls the same endpoint. The cookie
// is read by the layouts to render `.dark`.
Route::get('/set-theme', [ThemeController::class, 'toggle'])->name('theme.set');

// The language preference (id/en) as a cookie: the public toggle is a plain
// no-JS link — never a form, so the pages that promise "no form"
// (booking/consultation gates) keep that promise. The cookie is read by the
// LocaleMiddleware, which sets the active locale before any view renders.
Route::get('/set-locale/{locale}', [LocaleController::class, 'set'])
    ->whereIn('locale', ['id', 'en'])
    ->name('locale.set');

// The booking form (concept/pages/booking.md). The GET stays open: a Guest
// sees the gate screen with the two links, and a signed-in account that is
// not a Client sees why the form is not for them.
Route::get('/booking', [BookingController::class, 'create'])->name('booking');

// The submit refuses a Guest in the store action itself — the gate is a
// screen, not middleware — and the request's own authorisation answers 403
// for a signed-in account that is not a Client.
Route::post('/booking', [BookingController::class, 'store'])
    ->middleware('throttle:10,1,booking')
    ->name('booking.store');

// The consultation form (concept/pages/consultation.md). The GET stays open:
// a Guest sees the gate screen with the two links, and a signed-in account
// that is not a Client sees why the form is not for them.
Route::get('/consultation', [ConsultationController::class, 'create'])->name('consultation.create');

// The submit carries the same two gates the booking's submit carries.
Route::post('/consultation', [ConsultationController::class, 'store'])
    ->middleware('throttle:10,1,consultation')
    ->name('consultation.store');

// The content workspace — the proposal flow of the public content
// (concept/pages/content-management.md). The form and the delete ask for the
// content module's write; the list the read — the Owner reads the list and
// decides the queue (concept/02-roles-permissions.md:85).
Route::middleware('auth')->group(function (): void {
    Route::get('/content', [ContentController::class, 'index'])->name('content.index');

    // The propose form of one type, and its submit — the row lands in the
    // proposal flow (`status = menunggu`) server-side.
    Route::get('/content/{type}/create', [ContentController::class, 'create'])->name('content.create');
    Route::post('/content/{type}', [ContentController::class, 'store'])->name('content.store');

    // The edit form, the update of the proposal and the delete of the row.
    Route::get('/content/{type}/{id}/edit', [ContentController::class, 'edit'])->name('content.edit');
    Route::post('/content/{type}/{id}', [ContentController::class, 'update'])->name('content.update');

    // The delete asks for confirmation: the GET opens the screen that names
    // the row, and the POST performs it (a soft delete, the audit row keeps
    // the referent).
    Route::get('/content/{type}/{id}/delete', [ContentController::class, 'confirmDelete'])->name('content.delete');
    Route::post('/content/{type}/{id}/delete', [ContentController::class, 'destroy'])->name('content.destroy');
});

// Demo shortcuts (staff.php / manager.php / owner.php): friendly URLs that
// route by auth state — a signed-in user lands on their own dashboard; a
// guest is sent to the sign-in page (and returns here after signing in).
Route::get('/staff.php', fn () => Auth::check() ? redirect(homeDashboard()) : redirect()->guest(route('login')))->name('demo.staff');
Route::get('/manager.php', fn () => Auth::check() ? redirect(homeDashboard()) : redirect()->guest(route('login')))->name('demo.manager');
Route::get('/owner.php', fn () => Auth::check() ? redirect(homeDashboard()) : redirect()->guest(route('login')))->name('demo.owner');

// Media serving through Laravel (merged-root hosts often 403 the internal
// /storage rewrite; the /media base is host-agnostic).
$streamMedia = static function (string $path) {
    $path = str_replace('\\', '/', $path);
    if (str_contains($path, '..') || str_starts_with($path, '/')) {
        abort(404);
    }

    // Resolve against both candidate bases: app/public/{p} and
    // app/public/media/{p} (media paths carry a leading media/media/ tail).
    $bases = [storage_path('app/public'), storage_path('app/public/media')];
    $real = false;
    foreach ($bases as $base) {
        $candidate = realpath($base.'/'.$path);
        if ($candidate !== false && is_file($candidate) && str_starts_with($candidate, $base)) {
            $real = $candidate;
            break;
        }
    }

    if ($real === false) {
        abort(404);
    }

    $mime = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'webp' => 'image/webp', 'gif' => 'image/gif', 'avif' => 'image/avif',
        'svg' => 'image/svg+xml', 'ico' => 'image/x-icon', 'pdf' => 'application/pdf',
        'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav', 'zip' => 'application/zip', 'csv' => 'text/csv',
    ];
    $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));

    return response()->file($real, [
        'Content-Type' => $mime[$ext] ?? 'application/octet-stream',
        'Cache-Control' => 'public, max-age=86400',
    ]);
};

Route::get('/media/{path}', $streamMedia)->where('path', '.*')->name('media.file');
Route::get('/storage/{path}', $streamMedia)->where('path', '.*')->name('storage.file');
