<?php

namespace App\Http\Controllers\Vendor;

use App\Audit\AuditLogger;
use App\Enums\AccountStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\VendorStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StoreVendorAccountRequest;
use App\Http\Requests\Vendor\StoreVendorRequest;
use App\Http\Requests\Vendor\UpdateVendorRequest;
use App\Models\User;
use App\Models\Vendor;
use App\Services\SessionTerminator;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Vendor — the module's entry screen (concept/06-vendor-management.md:9-20).
 *
 * The register reads the vendor table and writes nothing: the search, the
 * status filter and the pagination are the whole of it. The gate decides who
 * may read the module — the view never does — and the write capability is
 * passed to the view so a control can never disagree with the rule.
 */
class VendorController extends Controller
{
    /**
     * The register's page size (the master plan's ruling).
     */
    private const PER_PAGE = 25;

    /**
     * The longest search term the screen accepts.
     *
     * The two columns it is matched against are 255 characters wide, so a
     * longer term can never match more than its first 255 and only makes the
     * URL unwieldy.
     */
    private const MAX_SEARCH_LENGTH = 255;

    /**
     * The vendor register.
     *
     * Read is authorised here, on the server, on every request: a Staff
     * account whose Manager has not granted the vendor module gets 403, not an
     * empty register, and a hidden control is never the authority.
     */
    public function index(Request $request): View
    {
        Gate::authorize('read-module', Module::Vendor);

        // The search is matched as a substring of the name or the service type,
        // the two columns concept/06-vendor-management.md:12 names. A `%` or
        // `_` in the term acts as a wildcard — acceptable for a search box —
        // and never raises an error.
        //
        // The query string may also carry `?q[]=…`, which arrives as an array;
        // a value that is not a string is no search term at all. Casting it
        // would be an array-to-string error, and the screen must render.
        $rawSearch = $request->query('q', '');

        $search = is_string($rawSearch)
            ? Str::substr(trim($rawSearch), 0, self::MAX_SEARCH_LENGTH)
            : '';

        // `tryFrom` resolves a known status and yields null for anything else,
        // so a crafted `?status=wat` widens the register instead of emptying
        // it. A non-string value, `?status[]=…`, is unknown in the same way.
        $rawStatus = $request->query('status', '');

        $status = is_string($rawStatus) ? VendorStatus::tryFrom($rawStatus) : null;

        $vendors = Vendor::query()
            ->when($search !== '', function ($query) use ($search): void {
                // One group, so the `or` cannot escape the rest of the query
                // and widen the status filter with it.
                $query->where(function ($query) use ($search): void {
                    $query->where('nama_vendor', 'like', '%'.$search.'%')
                        ->orWhere('jenis_vendor', 'like', '%'.$search.'%');
                });
            })
            ->when($status !== null, fn ($query) => $query->where('status_vendor', $status))
            // A directory, not a calendar: alphabetical, then by id so two
            // vendors with one name keep a stable order across pages.
            ->orderBy('nama_vendor')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            // The search and the filter survive a page change: a visitor who
            // narrowed the register must not land on page 2 of the full list.
            ->withQueryString();

        return view('vendor.index', [
            'vendors' => $vendors,
            // The same gate the server answers with, so the control and the
            // rule can never disagree. Nothing consumes it yet: the register's
            // write controls arrive with the routes that serve them.
            'canWrite' => Gate::allows('write-module', Module::Vendor),
            'search' => $search,
            'status' => $status,
        ]);
    }

    /**
     * The vendor detail.
     *
     * Read is authorised here, on the server, on every request: a Staff
     * account without the vendor module gets 403, never an empty screen.
     * The event-link section is Task 22's.
     */
    public function show(Vendor $vendor): View
    {
        Gate::authorize('read-module', Module::Vendor);

        return view('vendor.show', [
            'vendor' => $vendor,
            // The same gate the server answers with, so the control and the
            // rule can never disagree.
            'canWrite' => Gate::allows('write-module', Module::Vendor),
            // The event-link section: concept/08-reports-audit.md:50-52 makes
            // the vendor's event links the second half of the vendor report.
            'eventVendors' => $vendor->eventVendors()->with(['event', 'need'])->orderBy('id')->get(),
            // The vendor's own account, when it has one (owner decision
            // 2026-11-09). Creating and revoking it is staff administration,
            // so the section is governed by `manage-staff` — a Manager's
            // ability — and never by the vendor module alone.
            'akun' => $vendor->akun()->first(),
            'canManageAccount' => Gate::allows('manage-staff'),
            // The English companion of a failed field is resolved from the
            // stable rule keys the request remembered, so the copy survives a
            // reworded Indonesian message.
            'english' => StoreVendorAccountRequest::englishMessages(session(StoreVendorAccountRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Create the vendor's own account from its record.
     *
     * The vendor is already a record; this adds the login to it, so the
     * assignment appears in the vendor's own portal instead of staff
     * notifying it by WhatsApp or email (owner decision 2026-11-09). The
     * pattern is the Staff account's, exactly: an initial password the
     * account must replace at its first sign-in.
     */
    public function storeAccount(StoreVendorAccountRequest $request, Vendor $vendor): RedirectResponse
    {
        Gate::authorize('manage-staff');

        // One account per vendor record: the form is not rendered once the
        // account exists, and a replayed POST is answered with the detail
        // rather than a second account.
        if ($vendor->akun()->exists()) {
            return redirect()->route('vendors.show', $vendor);
        }

        try {
            // The account row and the audit row that records its creation
            // commit together or not at all. An account whose creation was
            // never audited is exactly what the audit log exists to prevent.
            DB::transaction(function () use ($request, $vendor): void {
                $akun = User::create([
                    // The name is the record's: a vendor account has no name
                    // of its own to disagree with the register.
                    'nama' => $vendor->nama_vendor,
                    'email' => (string) $request->input('email'),
                    'telepon' => (string) $request->input('telepon'),
                    // The model casts `password` to `hashed`, so the plaintext
                    // is hashed on its way into the database.
                    'password' => (string) $request->input('password_awal'),
                    // Role and vendor pointer are forced server-side: the
                    // request accepts neither, so a crafted payload cannot
                    // mint an account for another vendor.
                    'peran' => Role::Vendor,
                    'vendor_id' => $vendor->id,
                    'status' => AccountStatus::Aktif,
                ]);

                // The Manager sets the initial password; the account must
                // replace it at its first sign-in. The flag is not fillable:
                // it is set after the row and saved, exactly as the Staff
                // account's creation does.
                $akun->harus_ganti_password = true;
                $akun->save();

                // The new account is the actor of its own creation audit,
                // as the Staff account's creation is. The payload holds the
                // non-secret facts only: the password never reaches the log.
                AuditLogger::record($akun, 'buat', 'akun', $akun->id, null, [
                    'nama' => $akun->nama,
                    'peran' => Role::Vendor->value,
                    'vendor_id' => $vendor->id,
                    'status' => AccountStatus::Aktif->value,
                    'harus_ganti_password' => true,
                ]);
            });
        } catch (QueryException $exception) {
            // Two simultaneous creations of the same account both pass the
            // unique rules; only the database index can stop the second one.
            // Its violation is an ordinary inline validation error, never a
            // 500. Every other database failure is rethrown unchanged.
            $request->failOnDuplicate($exception);
        }

        return redirect()->route('vendors.show', $vendor);
    }

    /**
     * Revoke the vendor's account.
     *
     * The account is never deleted and its record stays: the status becomes
     * `nonaktif` and every live session ends.
     */
    public function revokeAccount(Vendor $vendor): RedirectResponse
    {
        Gate::authorize('manage-staff');

        $akun = $vendor->akun()->first();

        if ($akun === null) {
            return redirect()->route('vendors.show', $vendor);
        }

        // The account is already revoked: there is no change to record and no
        // session to end. The request is answered with a silent redirect.
        if ($akun->accountStatus() === AccountStatus::Nonaktif) {
            return redirect()->route('vendors.show', $vendor);
        }

        $actor = Auth::user();
        $before = ['status' => $akun->accountStatus()->value];

        DB::transaction(function () use ($actor, $akun, $before): void {
            $akun->status = AccountStatus::Nonaktif;
            $akun->save();

            AuditLogger::record($actor, 'revoke', 'akun', $akun->id, $before, [
                'status' => AccountStatus::Nonaktif->value,
            ]);
        });

        // The revoked account loses access immediately: every session it
        // holds, on every device, ends here.
        SessionTerminator::terminateAllSessions($akun);

        return redirect()->route('vendors.show', $vendor);
    }

    /**
     * Reactivate the vendor's revoked account.
     */
    public function reactivateAccount(Vendor $vendor): RedirectResponse
    {
        Gate::authorize('manage-staff');

        $akun = $vendor->akun()->first();

        if ($akun === null) {
            return redirect()->route('vendors.show', $vendor);
        }

        if ($akun->accountStatus() === AccountStatus::Aktif) {
            return redirect()->route('vendors.show', $vendor);
        }

        $actor = Auth::user();
        $before = ['status' => $akun->accountStatus()->value];

        DB::transaction(function () use ($actor, $akun, $before): void {
            $akun->status = AccountStatus::Aktif;
            $akun->save();

            // The audit vocabulary has no separate "reactivate" action:
            // `ubah` is the correct mapping.
            AuditLogger::record($actor, 'ubah', 'akun', $akun->id, $before, [
                'status' => AccountStatus::Aktif->value,
            ]);
        });

        return redirect()->route('vendors.show', $vendor);
    }

    /**
     * Show the vendor-creation form.
     *
     * A new vendor is usable by default; both status options stay offered,
     * because the specification lists Status as a field of the add form too.
     */
    public function create(): View
    {
        Gate::authorize('write-module', Module::Vendor);

        return view('vendor.form', [
            'vendor' => new Vendor,
            'mode' => 'create',
            'heading' => 'Tambah Vendor',
            'headingEnglish' => 'Add vendor',
            'submitLabel' => 'Simpan',
            'statusOptions' => VendorStatus::cases(),
            'selectedStatus' => VendorStatus::Aktif,
            'formAction' => route('vendors.store'),
            // The English companion of a failed field is resolved from the
            // stable rule keys the request remembered, so the copy survives a
            // reworded Indonesian message.
            'english' => StoreVendorRequest::englishMessages(session(StoreVendorRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Create the vendor the request describes.
     *
     * The request has already authorised the write. The vendor row and the
     * audit row that records its creation commit together or not at all: a
     * vendor that was never audited is exactly what the audit log exists to
     * prevent.
     */
    public function store(StoreVendorRequest $request): RedirectResponse
    {
        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor): void {
            $vendor = Vendor::create([
                'nama_vendor' => (string) $request->input('nama_vendor'),
                'jenis_vendor' => (string) $request->input('jenis_vendor'),
                'alamat' => $request->input('alamat'),
                'kontak' => $request->input('kontak'),
                'status_vendor' => $request->input('status_vendor'),
            ]);

            // The vocabulary is closed: a creation is `buat` on the `vendor`
            // entity, the actor is the signed-in account, and the payload
            // holds the six facts only.
            AuditLogger::record($actor, 'buat', 'vendor', $vendor->id, null, $vendor->auditPayload());
        });

        // The house redirects silently: the updated register is the confirmation.
        return redirect()->route('vendors.index');
    }

    /**
     * Show the vendor-edit form.
     */
    public function edit(Vendor $vendor): View
    {
        Gate::authorize('write-module', Module::Vendor);

        return view('vendor.form', [
            'vendor' => $vendor,
            'mode' => 'edit',
            'heading' => 'Ubah Vendor',
            'headingEnglish' => 'Edit vendor',
            'submitLabel' => 'Simpan',
            'statusOptions' => VendorStatus::cases(),
            'selectedStatus' => $vendor->status_vendor,
            'formAction' => route('vendors.update', $vendor),
            'english' => UpdateVendorRequest::englishMessages(session(UpdateVendorRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Apply the fields the request describes.
     *
     * The request has already authorised the write. The change and its audit
     * row commit together or not at all — a change that was never audited is
     * what the audit log exists to prevent.
     */
    public function update(UpdateVendorRequest $request, Vendor $vendor): RedirectResponse
    {
        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor, $vendor): void {
            // The values as they were, captured before the change, so the
            // audit row carries the real before state and not the new one.
            $before = $vendor->auditPayload();

            $vendor->fill([
                'nama_vendor' => (string) $request->input('nama_vendor'),
                'jenis_vendor' => (string) $request->input('jenis_vendor'),
                'alamat' => $request->input('alamat'),
                'kontak' => $request->input('kontak'),
                'status_vendor' => $request->input('status_vendor'),
            ])->save();

            // A status change is an ordinary `ubah` row: the audit vocabulary
            // has no separate action for it.
            AuditLogger::record($actor, 'ubah', 'vendor', $vendor->id, $before, $vendor->auditPayload());
        });

        return redirect()->route('vendors.index');
    }

    /**
     * Deactivate a vendor.
     *
     * The model soft-deletes, so the row and the audit trail keep their
     * referent. The relations are not touched: a deleted vendor stays present
     * in old records, which is the specification's "tetap ada di data lama"
     * (concept/06-vendor-management.md:74).
     *
     * The deactivation and its audit row commit together or not at all: a
     * change that was never audited is exactly what the audit log exists to
     * prevent.
     */
    public function destroy(Vendor $vendor): RedirectResponse
    {
        Gate::authorize('write-module', Module::Vendor);

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $vendor): void {
            $before = $vendor->auditPayload();

            $vendor->delete();

            AuditLogger::record($actor, 'hapus', 'vendor', $vendor->id, $before, null);
        });

        // The house redirects silently: the row's disappearance is the
        // feedback, as with the create and the edit.
        return redirect()->route('vendors.index');
    }
}
