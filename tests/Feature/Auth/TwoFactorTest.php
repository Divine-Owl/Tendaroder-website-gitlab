<?php

namespace Tests\Feature\Auth;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The suite defaults to the `array` session driver, which never
        // writes the `sessions` table. These tests assert on the absence of
        // a session row for an account that must not be authenticated, so
        // they run the driver `.env` uses as well.
        config(['session.driver' => 'database']);
    }

    public function test_web_manager_sign_in_requires_a_two_factor_code(): void
    {
        $webManager = $this->enrolledWebManager();

        $response = $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        // The password is proven, the second factor is not: the sign-in ends
        // on the challenge, not on the admin area.
        $response->assertRedirect(route('auth.two-factor.challenge'));
        $this->assertGuest();

        // A sign-in that has not completed writes no audit row.
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_web_manager_reaches_the_admin_area_only_after_two_factor_succeeds(): void
    {
        $webManager = $this->enrolledWebManager();

        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        $this->withSessionCookie()->post(route('auth.two-factor.challenge'), [
            'code' => $this->currentCode($webManager),
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($webManager);
        $this->get(route('admin.dashboard'))->assertOk();

        // The completed sign-in is written to the audit log exactly once.
        $this->assertSame(1, AuditLog::query()->where('action', 'masuk')->count());
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $webManager->id,
            'actor_role' => 'web_manager',
            'action' => 'masuk',
            'entity' => 'akun',
            'entity_id' => $webManager->id,
        ]);
    }

    public function test_invalid_two_factor_code_is_rejected(): void
    {
        $webManager = $this->enrolledWebManager();

        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        $response = $this->withSessionCookie()->post(route('auth.two-factor.challenge'), [
            'code' => $this->wrongCode($webManager),
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertDatabaseMissing('sessions', ['user_id' => $webManager->id]);
    }

    public function test_web_manager_is_not_authenticated_before_the_code_is_accepted(): void
    {
        $webManager = $this->enrolledWebManager();

        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        // The guard holds nobody: the password alone never authenticates the
        // Web Manager account.
        $this->assertGuest();
        $this->assertFalse(Auth::check());
        $this->assertNull(Auth::user());
        $this->assertDatabaseMissing('sessions', ['user_id' => $webManager->id]);

        // The pending state holds the intended user's id and nothing else:
        // never the secret, never the password.
        $pending = session()->get(TwoFactorController::PENDING_USER_ID_KEY);

        $this->assertSame($webManager->id, $pending);
        $this->assertIsInt($pending);
        $this->assertStringNotContainsString(
            (string) $webManager->two_factor_secret,
            (string) json_encode(session()->all()),
        );
    }

    public function test_rejected_two_factor_code_writes_no_audit_row(): void
    {
        $webManager = $this->enrolledWebManager();

        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        $this->withSessionCookie()->post(route('auth.two-factor.challenge'), [
            'code' => $this->wrongCode($webManager),
        ]);

        // The audit vocabulary has no "failed" action: a rejected code
        // writes nothing at all.
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_rejected_two_factor_code_ends_the_pending_challenge(): void
    {
        $webManager = $this->enrolledWebManager();

        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        $this->withSessionCookie()->post(route('auth.two-factor.challenge'), [
            'code' => $this->wrongCode($webManager),
        ])->assertRedirect(route('login'));

        // One password proof yields one guess: the pending state is gone, so
        // the challenge page is unreachable and a further guess is refused
        // without a fresh password proof.
        $this->assertNull(session()->get(TwoFactorController::PENDING_USER_ID_KEY));

        $this->withSessionCookie()->get(route('auth.two-factor.challenge'))
            ->assertRedirect(route('login'));

        $this->withSessionCookie()->post(route('auth.two-factor.challenge'), [
            'code' => $this->currentCode($webManager),
        ])->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_revoked_web_manager_cannot_complete_a_pending_challenge(): void
    {
        $webManager = $this->enrolledWebManager();

        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        // The Owner revokes the account between the password check and the
        // code: the challenge re-checks the account before accepting it.
        $webManager->status = AccountStatus::Nonaktif;
        $webManager->save();

        $this->withSessionCookie()->post(route('auth.two-factor.challenge'), [
            'code' => $this->currentCode($webManager),
        ])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_exceeding_the_rate_limit_ends_the_pending_challenge(): void
    {
        $webManager = $this->enrolledWebManager();

        // The challenge allows a handful of guesses a minute. Every guess
        // needs its own password proof, because a rejected code ends its
        // challenge.
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/signin', [
                'email' => $webManager->email,
                'password' => 'password',
            ]);

            $this->withSessionCookie()->post(route('auth.two-factor.challenge'), [
                'code' => $this->wrongCode($webManager),
            ])->assertRedirect(route('login'));
        }

        // One more password proof, so the challenge is waiting again.
        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        $this->assertSame(
            $webManager->id,
            session()->get(TwoFactorController::PENDING_USER_ID_KEY),
        );

        // The guess budget is spent: the challenge ends for good.
        $response = $this->withSessionCookie()->post(route('auth.two-factor.challenge'), [
            'code' => $this->wrongCode($webManager),
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'code' => 'Terlalu banyak percobaan masuk. Silakan coba lagi nanti.',
        ]);

        // The exhausted budget is bilingual as well.
        $this->withSessionCookie()->get(route('login'))
            ->assertOk()
            ->assertSeeInOrder([
                'Terlalu banyak percobaan masuk. Silakan coba lagi nanti.',
                'Too many sign-in attempts. Please try again later.',
            ]);

        // The pending state is discarded: the visitor must sign in again
        // with the password before getting another attempt.
        $this->assertNull(session()->get(TwoFactorController::PENDING_USER_ID_KEY));
        $this->assertGuest();

        // And the route's own throttle is the hard backstop: it refuses the
        // requests that come after the budget is spent.
        $this->withSessionCookie()->post(route('auth.two-factor.challenge'), [
            'code' => $this->wrongCode($webManager),
        ])->assertStatus(429);
    }

    public function test_web_manager_enrolment_page_shows_the_qr_without_exposing_the_secret(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        // The password is proven; the account is not authenticated yet.
        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        $response = $this->withSessionCookie()->get(route('auth.two-factor.enrol'));

        $response->assertOk();

        // The QR is rendered locally, as an inline SVG.
        $response->assertSee('<svg', false);

        // The secret is stored on the account, encrypted.
        $secret = $webManager->fresh()->two_factor_secret;

        $this->assertNotNull($secret);

        // The page carries the QR, never the secret itself and never the
        // otpauth URI: the credential is encoded in the matrix, not written
        // out. Neither value may ever appear in the page.
        //
        // The assertions are written as booleans on purpose: a failed
        // `assertStringNotContainsString()` would render the secret — the
        // needle — in the failure message. The custom message carries no
        // credential, and the assertion still fails on a leak.
        $content = (string) $response->getContent();

        $this->assertStringNotContainsString('otpauth://', $content);
        $this->assertFalse(
            str_contains($content, (string) $secret),
            'the enrolment page leaks the two-factor secret',
        );

        // A second visit does not replace the secret: the QR the account
        // holder scanned is still the QR they are enrolling.
        //
        // The comparison is a boolean for the same reason: a failed
        // `assertSame()` would render both operands — the secret — in the
        // failure message.
        $this->withSessionCookie()->get(route('auth.two-factor.enrol'))->assertOk();

        $this->assertTrue(
            hash_equals((string) $secret, (string) $webManager->fresh()->two_factor_secret),
            'the enrolment page replaced the two-factor secret',
        );
    }

    public function test_web_manager_enrolment_with_a_wrong_code_is_rejected_and_ends_the_pending_challenge(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        $this->withSessionCookie()->get(route('auth.two-factor.enrol'))->assertOk();

        $response = $this->withSessionCookie()->post(route('auth.two-factor.enrol'), [
            'code' => $this->wrongCode($webManager),
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('code');

        // The enrolment is not complete, and the challenge is over: the
        // visitor has to prove the password again before another attempt.
        $this->assertNull($webManager->fresh()->two_factor_confirmed_at);
        $this->assertNull(session()->get(TwoFactorController::PENDING_USER_ID_KEY));
        $this->assertGuest();
    }

    public function test_web_manager_completes_enrolment_with_a_valid_code(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        $this->withSessionCookie()->get(route('auth.two-factor.enrol'))->assertOk();

        $response = $this->withSessionCookie()->post(route('auth.two-factor.enrol'), [
            'code' => $this->currentCode($webManager),
        ]);

        $response->assertRedirect(route('admin.dashboard'));

        // The enrolment is complete: the account proved it can generate a
        // code, so the secret is confirmed.
        $this->assertNotNull($webManager->fresh()->two_factor_confirmed_at);

        // The account is authenticated now that the second factor is proven.
        $this->assertAuthenticatedAs($webManager);

        // The completed sign-in is written to the audit log exactly once.
        $this->assertSame(1, AuditLog::query()->where('action', 'masuk')->count());
    }

    public function test_a_rejected_code_renders_both_languages_on_the_sign_in_page(): void
    {
        $webManager = $this->enrolledWebManager();

        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        $this->withSessionCookie()->post(route('auth.two-factor.challenge'), [
            'code' => $this->wrongCode($webManager),
        ])->assertRedirect(route('login'));

        // The sign-in page shows the Indonesian line and its English
        // companion, in that order.
        $this->withSessionCookie()->get(route('login'))
            ->assertOk()
            ->assertSeeInOrder([
                'Kode dua faktor tidak valid',
                'The two-factor code is invalid',
            ]);
    }

    public function test_the_english_companion_does_not_depend_on_the_indonesian_wording(): void
    {
        // The English line is resolved from the stable rule key, not from
        // the message text: a reworded Indonesian message still renders the
        // English companion. A view that compared the message string would
        // drop it here.
        //
        // The error bag is flashed in the shape the framework serialises it
        // in, with the Indonesian line reworded.
        $this->withSession([
            'errors' => [
                'default' => [
                    'format' => ':message',
                    'messages' => [
                        'code' => ['Kode dua faktor tidak valid (teks yang diubah)'],
                    ],
                ],
            ],
            TwoFactorController::FAILURE_KEYS => ['code' => [TwoFactorController::INVALID_CODE_RULE]],
        ])->withSessionCookie()->get(route('login'))
            ->assertOk()
            ->assertSee('Kode dua faktor tidak valid (teks yang diubah)')
            ->assertSee('The two-factor code is invalid');
    }

    public function test_the_guess_budget_is_bounded_per_account_when_the_address_rotates(): void
    {
        $webManager = $this->enrolledWebManager();

        // Twenty guesses, each from a different address: the visitor's own
        // budget is never spent, because it is keyed by the pair of address
        // and account.
        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $address = '10.0.0.'.$attempt;

            $this->withServerVariables(['REMOTE_ADDR' => $address])
                ->post('/signin', [
                    'email' => $webManager->email,
                    'password' => 'password',
                ]);

            $this->withServerVariables(['REMOTE_ADDR' => $address])
                ->withSessionCookie()
                ->post(route('auth.two-factor.challenge'), [
                    'code' => $this->wrongCode($webManager),
                ])->assertRedirect(route('login'));
        }

        // The account's own budget is spent: the next guess is refused, even
        // though it comes from an address that never guessed before.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->post('/signin', [
                'email' => $webManager->email,
                'password' => 'password',
            ]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->withSessionCookie()
            ->post(route('auth.two-factor.challenge'), [
                'code' => $this->wrongCode($webManager),
            ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'code' => 'Terlalu banyak percobaan masuk. Silakan coba lagi nanti.',
        ]);

        // The challenge is over: the visitor has to prove the password again.
        $this->assertNull(session()->get(TwoFactorController::PENDING_USER_ID_KEY));
    }

    public function test_the_enrolment_route_refuses_the_seventh_attempt(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        // The password is proven; the enrolment page stores the secret.
        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        $this->withSessionCookie()->get(route('auth.two-factor.enrol'))->assertOk();

        // Six enrolment attempts a minute are answered as usual.
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->post('/signin', [
                'email' => $webManager->email,
                'password' => 'password',
            ]);

            $this->withSessionCookie()->post(route('auth.two-factor.enrol'), [
                'code' => $this->wrongCode($webManager),
            ])->assertStatus(302);
        }

        // The seventh attempt is refused by the route's own throttle.
        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ]);

        $response = $this->withSessionCookie()->post(route('auth.two-factor.enrol'), [
            'code' => $this->wrongCode($webManager),
        ]);

        $response->assertStatus(429);

        // The refusal is bilingual: the Indonesian line first, its English
        // companion beneath it.
        $response->assertSeeInOrder([
            'Terlalu banyak permintaan. Silakan coba lagi sebentar lagi.',
            'Too many requests. Please try again in a moment.',
        ]);
    }

    /**
     * A Web Manager account that has already enrolled its second factor.
     */
    private function enrolledWebManager(): User
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $this->twoFactor()->enrol($webManager);

        $webManager->two_factor_confirmed_at = now();
        $webManager->save();

        return $webManager->fresh();
    }

    /**
     * The code the Web Manager's authenticator app shows right now.
     */
    private function currentCode(User $webManager): string
    {
        return (new Google2FA)->getCurrentOtp($this->secret($webManager));
    }

    /**
     * A code that is certainly not the current one.
     */
    private function wrongCode(User $webManager): string
    {
        $current = $this->currentCode($webManager);

        return $current === '000000' ? '111111' : '000000';
    }

    /**
     * The secret stored on the account, read back from the database.
     *
     * The enrolment page is what stores it, so the account in memory may
     * never have seen it.
     */
    private function secret(User $webManager): string
    {
        return (string) $webManager->fresh()->two_factor_secret;
    }

    /**
     * The two-factor service.
     */
    private function twoFactor(): TwoFactorService
    {
        return app(TwoFactorService::class);
    }

    /**
     * Send the current session cookie, as a browser does on every request.
     *
     * The test client never resends response cookies, so each request would
     * otherwise start a fresh session id and never read the previous
     * request's session back.
     */
    private function withSessionCookie(): static
    {
        return $this->withCookies([session()->getName() => session()->getId()]);
    }
}
