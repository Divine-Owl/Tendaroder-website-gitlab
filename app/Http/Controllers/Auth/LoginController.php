<?php

namespace App\Http\Controllers\Auth;

use App\Audit\AuditLogger;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\SessionTerminator;
use App\Support\SessionNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * How many sign-in requests a single address may send per minute.
     *
     * The password check is the first factor of every sign-in, and it was
     * unbounded: an attacker who knew a password could try it as often as
     * the network allowed. Ten attempts a minute is generous for a person
     * who mistypes their password and useless for a guesser.
     */
    public const SIGN_IN_REQUESTS_PER_MINUTE = 10;

    /**
     * Show the sign-in form.
     *
     * The `guest` middleware has no default redirect target in Laravel 13,
     * so the already-signed-in case is handled here explicitly: the visitor
     * goes to their own role landing.
     *
     * The English companion of a sign-in failure is resolved here from the
     * stable rule key the request remembered, exactly as the Owner screens
     * resolve the companions of their own form errors. The two-factor
     * failure is resolved the same way: the stable rule the challenge
     * flashed is looked up in the copy map, so the bilingual pair never
     * depends on the wording of one language.
     *
     * The notice of a forced logout is resolved the same way: the stable
     * rule the middleware flashed is looked up in the copy map, so the
     * bilingual pair never depends on the wording of one language.
     */
    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended($this->roleLanding(Auth::user()));
        }

        return view('auth.login', [
            'english' => array_merge_recursive(
                LoginRequest::englishMessages(session(LoginRequest::FAILURE_KEYS, [])),
                TwoFactorController::englishMessages(session(TwoFactorController::FAILURE_KEYS, [])),
            ),
            'sessionNotice' => SessionNotice::current(),
        ]);
    }

    /**
     * Sign the visitor in and send them onward.
     *
     * A stored intended URL (booking, consultation) wins over the role
     * landing, per concept/pages/signin-register.md.
     *
     * The Web Manager account signs in with two factors: the password only
     * starts the second factor, it does not authenticate the account. The
     * pending state holds the intended user's id and nothing else, and the
     * sign-in is completed — and audited — once the code is accepted.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $pending = $request->authenticate();

        if ($pending !== null) {
            $request->session()->put(TwoFactorController::PENDING_USER_ID_KEY, $pending->id);

            return redirect()->route($pending->hasConfirmedTwoFactor()
                ? 'auth.two-factor.challenge'
                : 'auth.two-factor.enrol');
        }

        $user = Auth::user();

        AuditLogger::record($user, 'masuk', 'akun', $user->id);

        return redirect()->intended($this->roleLanding($user));
    }

    /**
     * End the current session.
     *
     * The session ends before the audit row is written, so a failing audit
     * write can never leave the visitor signed in. This ends only the
     * current session — ending every session of a user is
     * `SessionTerminator::terminateAllSessions()`.
     */
    public function destroy(Request $request): RedirectResponse
    {
        return SessionTerminator::endCurrentSession($request, Auth::user());
    }

    /**
     * The signed-in user's landing page, resolved from the route table
     * (concept/03-account-system.md: success redirects per role; Staff and
     * Manager share `/dashboard`).
     */
    private function roleLanding(User $user): string
    {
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
