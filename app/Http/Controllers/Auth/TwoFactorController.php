<?php

namespace App\Http\Controllers\Auth;

use App\Audit\AuditLogger;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * The second factor of the Web Manager account.
 *
 * The Web Manager is the only role that signs in with two factors. The
 * first sign-in enrols the account: the secret is generated there, on the
 * Web Manager's own page, and the Owner never sees it. Every later sign-in
 * presents a code-only challenge.
 *
 * The pending state holds the intended user's id and nothing else — never
 * the secret, never the password — and it is discarded when the challenge
 * completes, when a code is rejected, and when the rate limit ends it.
 */
class TwoFactorController extends Controller
{
    /**
     * The session key holding the id of the account whose sign-in is waiting
     * for its second factor.
     */
    public const PENDING_USER_ID_KEY = 'two_factor_pending_user_id';

    /**
     * How many codes may be guessed per minute, per visitor and account.
     *
     * A six-digit code is a small space: without a bound, the second factor
     * is no factor at all. The budget is keyed by the pair of address and
     * account, so one visitor cannot spend another visitor's budget.
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * How many codes may be guessed per minute, per account.
     *
     * The budget above is keyed by the pair of address and account, so a
     * visitor who rotates addresses gets a fresh budget for every one of
     * them. This budget is the backstop that survives the rotation: it is
     * counted per account alone, so the guesses of a whole fleet of
     * addresses still run into a wall. The limit is generous on purpose —
     * it must never lock a legitimate account holder out of its own
     * account.
     */
    public const ACCOUNT_MAX_ATTEMPTS = 20;

    /**
     * How many requests the challenge route accepts per minute.
     *
     * One request above the guess budget, on purpose. The request that ends
     * the challenge has to reach the controller, because an aborted request
     * cannot save the session and therefore cannot discard the pending
     * state. The route's own throttle is the hard backstop for a flood of
     * requests; the guess budget is what ends the challenge.
     */
    public const REQUESTS_PER_MINUTE = self::MAX_ATTEMPTS + 1;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * The error bag carries the Indonesian line; this slot carries the rule
     * key, so the view resolves the English companion from the copy map
     * instead of comparing message strings.
     */
    public const FAILURE_KEYS = 'two_factor_failure_keys';

    /**
     * The stable rule key of a rejected code.
     */
    public const INVALID_CODE_RULE = 'code.invalid';

    /**
     * The stable rule key of an exhausted guess budget.
     */
    public const TOO_MANY_ATTEMPTS_RULE = 'code.too_many_attempts';

    /**
     * The bilingual copy of every two-factor failure, keyed by the stable
     * rule key. The Indonesian line is the one the validator shows; the
     * English line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        self::INVALID_CODE_RULE => [
            'id' => 'Kode dua faktor tidak valid',
            'en' => 'The two-factor code is invalid',
        ],
        self::TOO_MANY_ATTEMPTS_RULE => [
            'id' => 'Terlalu banyak percobaan masuk. Silakan coba lagi nanti.',
            'en' => 'Too many sign-in attempts. Please try again later.',
        ],
    ];

    /**
     * Show the enrolment page: the QR code and the code field.
     *
     * The secret is generated here, on the Web Manager's own first sign-in.
     * It is the only page that ever holds the secret, and the Owner never
     * sees it.
     */
    public function enrol(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        $secret = $user->two_factor_secret;

        if ($secret === null) {
            $secret = TwoFactorService::enrol($user);
        }

        return view('auth.two-factor-enrol', [
            'qrCode' => TwoFactorService::enrolmentQrCode($user, $secret),
            'secret' => $secret,
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * Check the code that proves the enrolment.
     *
     * The enrolment is complete only once the account has shown it can
     * generate a code: until then the account may not sign in.
     */
    public function confirmEnrolment(Request $request): RedirectResponse
    {
        return $this->verifyCode($request, true);
    }

    /**
     * Show the code-only challenge of every later sign-in.
     */
    public function challenge(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $user->hasConfirmedTwoFactor()) {
            // The account never finished its enrolment: it enrols first.
            return redirect()->route('auth.two-factor.enrol');
        }

        return view('auth.two-factor-challenge');
    }

    /**
     * Check the code of the challenge.
     */
    public function verifyChallenge(Request $request): RedirectResponse
    {
        return $this->verifyCode($request, false);
    }

    /**
     * The English companion of every failed rule, keyed by field.
     *
     * The view renders these lines beside the Indonesian ones. The rule key
     * is the stable thing: a reworded Indonesian message never drops the
     * English companion, because the companion is resolved from the copy
     * map and not from the message text.
     *
     * @param  array<string, list<string>>  $failureKeys
     * @return array<string, list<string>>
     */
    public static function englishMessages(array $failureKeys): array
    {
        $english = [];

        foreach ($failureKeys as $field => $keys) {
            foreach ($keys as $key) {
                if (isset(self::COPY[$key]['en'])) {
                    $english[$field][] = self::COPY[$key]['en'];
                }
            }
        }

        return $english;
    }

    /**
     * Verify the submitted code and, when it is right, complete the sign-in.
     *
     * The account is authenticated only here: the password alone never
     * authenticates a Web Manager account.
     */
    private function verifyCode(Request $request, bool $enrolment): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null || (! $enrolment && ! $user->hasConfirmedTwoFactor())) {
            $this->clearPending($request);

            return redirect()->route('login');
        }

        if ($this->overBudget($request, $user)) {
            // The guess budget is spent: the challenge ends for good, and the
            // visitor has to sign in again with the password.
            $this->clearPending($request);

            return $this->failure($request, self::TOO_MANY_ATTEMPTS_RULE);
        }

        $this->recordAttempt($request, $user);

        // The code is a plain string: a crafted payload that carries an
        // array never reaches the verifier.
        $code = $request->input('code');

        if (! TwoFactorService::verify($user, is_string($code) ? $code : '')) {
            // One password proof yields one guess: the challenge ends with
            // the rejected code, and the visitor signs in again.
            $this->clearPending($request);

            return $this->failure($request, self::INVALID_CODE_RULE);
        }

        if ($enrolment) {
            $user->two_factor_confirmed_at = now();
            $user->save();
        }

        $this->clearPending($request);

        // The account is authenticated now that the second factor is proven.
        Auth::login($user);

        // The sign-in is written to the audit log once, when it completes.
        AuditLogger::record($user, 'masuk', 'akun', $user->id);

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * End the challenge with a bilingual error.
     *
     * The error bag carries the Indonesian line of the failed rule; the
     * stable rule key is flashed beside it, so the sign-in page can resolve
     * the English companion from the copy map. Comparing the message string
     * in the view would drop the English line as soon as the Indonesian copy
     * is reworded.
     */
    private function failure(Request $request, string $rule): RedirectResponse
    {
        $request->session()->flash(self::FAILURE_KEYS, ['code' => [$rule]]);

        return redirect()->route('login')
            ->withErrors(['code' => self::COPY[$rule]['id']]);
    }

    /**
     * The account whose sign-in waits for its second factor, or null.
     *
     * The account is read again on every step, and its status and role are
     * checked again: the Owner may have revoked the account between the
     * password check and the code.
     */
    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get(self::PENDING_USER_ID_KEY);

        if (! is_numeric($id)) {
            return null;
        }

        $user = User::query()->find((int) $id);

        if ($user === null) {
            return null;
        }

        if ($user->role() !== Role::WebManager || $user->accountStatus() !== AccountStatus::Aktif) {
            return null;
        }

        return $user;
    }

    /**
     * Discard the pending state: the challenge is over.
     */
    private function clearPending(Request $request): void
    {
        $request->session()->forget(self::PENDING_USER_ID_KEY);
    }

    /**
     * Whether the visitor has spent the guess budget of this minute.
     *
     * Two budgets are checked: the visitor's own — the pair of address and
     * account — and the account's, which no rotation of addresses can
     * escape.
     */
    private function overBudget(Request $request, User $user): bool
    {
        return RateLimiter::tooManyAttempts($this->budgetKey($request, $user), self::MAX_ATTEMPTS)
            || RateLimiter::tooManyAttempts($this->accountBudgetKey($user), self::ACCOUNT_MAX_ATTEMPTS);
    }

    /**
     * Count one guess against both budgets.
     */
    private function recordAttempt(Request $request, User $user): void
    {
        RateLimiter::hit($this->budgetKey($request, $user), 60);
        RateLimiter::hit($this->accountBudgetKey($user), 60);
    }

    /**
     * The key the visitor's guess budget is counted under.
     *
     * The pair of address and account is hashed: the key names neither the
     * visitor's address nor the account in the clear, and the two of them
     * together are what the budget belongs to.
     */
    private function budgetKey(Request $request, User $user): string
    {
        return 'two-factor-challenge:'.sha1(($request->ip() ?? 'unknown').'|'.$user->getKey());
    }

    /**
     * The key the account's guess budget is counted under.
     *
     * The account alone: this is the budget that a rotating set of
     * addresses cannot escape.
     */
    private function accountBudgetKey(User $user): string
    {
        return 'two-factor-account:'.sha1((string) $user->getKey());
    }
}
