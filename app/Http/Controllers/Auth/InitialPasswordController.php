<?php

namespace App\Http\Controllers\Auth;

use App\Audit\AuditLogger;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\InitialPasswordRequest;
use App\Models\User;
use App\Support\WebManagerNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The forced first-password change (concept/pages/web-manager.md:123).
 *
 * Any account that carries its initial password — set by the Web Manager,
 * by the Manager for its staff, or by the demo seed — must replace it
 * before it may work (ruling R18). The middleware sends a flagged account
 * here, and this screen is the only way past it.
 */
class InitialPasswordController extends Controller
{
    /**
     * Show the change form.
     *
     * An account without the flag has nothing to change here: it goes back
     * to its own landing page.
     */
    public function edit(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->mustChangePassword()) {
            return redirect()->to($this->roleLanding($user));
        }

        return view('auth.initial-password', [
            'english' => InitialPasswordRequest::englishMessages(
                session(InitialPasswordRequest::FAILURE_KEYS, []),
            ),
        ]);
    }

    /**
     * Replace the initial password.
     *
     * The new hash and the cleared flag commit together with the audit row:
     * an account that changed its password without that row would be exactly
     * what the audit log exists to prevent.
     */
    public function update(InitialPasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        // An account without the flag has nothing to change here: it goes
        // back to its own landing page, and no password is rewritten.
        if (! $user instanceof User || ! $user->mustChangePassword()) {
            return redirect()->to($this->roleLanding($user));
        }

        DB::transaction(function () use ($request, $user): void {
            // The model casts `password` to `hashed`, so the plaintext is
            // hashed on its way into the database.
            $user->password = (string) $request->input('password_awal');

            // The flag is not fillable: only this controller clears it.
            $user->harus_ganti_password = false;
            $user->save();

            // The row names the change, never the password itself: neither
            // in plaintext nor hashed.
            AuditLogger::record($user, 'ubah', 'akun', $user->getKey(), [
                'harus_ganti_password' => true,
            ], [
                'kata_sandi' => 'diganti',
                'harus_ganti_password' => false,
            ]);
        });

        WebManagerNotice::flash(WebManagerNotice::KATA_SANDI_DIGANTI);

        return redirect()->to($this->roleLanding($user));
    }

    /**
     * The signed-in user's landing page, resolved from the route table
     * (concept/03-account-system.md: success redirects per role; Staff and
     * Manager share `/dashboard`).
     *
     * The map is the sign-in controller's map, duplicated on purpose: that
     * controller is not this task's file, and both maps state the same rule
     * — a role's landing page.
     */
    private function roleLanding(?User $user): string
    {
        // The routes are behind the `auth` middleware, so an account is
        // always signed in here. A guest is answered with the sign-in page
        // rather than a type error.
        if (! $user instanceof User) {
            return route('login');
        }

        $routeName = match ($user->role()) {
            Role::Client => 'client.dashboard',
            Role::Staff, Role::Manager => 'dashboard',
            Role::Owner => 'owner.dashboard',
            Role::WebManager => 'admin.dashboard',
            // A vendor account lands in its own portal, never the staff
            // dashboard (owner decision 2026-11-09).
            Role::Vendor => 'vendor.dashboard',
        };

        return route($routeName);
    }
}
