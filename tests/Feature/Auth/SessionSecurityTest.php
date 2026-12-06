<?php

namespace Tests\Feature\Auth;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Middleware\EnforceIdleTimeout;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\SessionNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PragmaRX\Google2FA\Google2FA;
use RuntimeException;
use Tests\TestCase;

/**
 * The two protections of a live session.
 *
 * The account-status backstop ends the session of a revoked account on the
 * account's next request, for every role. The idle timeout ends the Web
 * Manager's session after 30 minutes without activity — the Web Manager
 * only, because no other role has an idle limit.
 */
class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The suite defaults to the `array` session driver, which never
        // writes the `sessions` table. These tests assert on real session
        // rows, so they run the driver `.env` uses as well. The connection
        // stays the default one, which already points at the test database.
        config(['session.driver' => 'database']);
    }

    public function test_revoked_account_is_logged_out_on_its_next_request(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->signIn($manager);

        $this->assertDatabaseHas('sessions', ['user_id' => $manager->id]);

        // The account is revoked behind the session's back: the row changes
        // without the session being terminated, so only the next request can
        // end it. This is the backstop a replayed cookie runs into.
        $manager->status = AccountStatus::Nonaktif;
        $manager->save();

        $response = $this->withSessionCookie()->get(route('dashboard'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas(SessionNotice::KEY, 'account_inactive');

        $this->assertGuest();

        // The session really ended: its row is gone.
        $this->assertDatabaseMissing('sessions', ['user_id' => $manager->id]);
    }

    public function test_revoked_web_manager_session_is_terminated_immediately(): void
    {
        $webManager = $this->signedInWebManager();

        $this->assertDatabaseHas('sessions', ['user_id' => $webManager->id]);

        $webManager->status = AccountStatus::Nonaktif;
        $webManager->save();

        $response = $this->withSessionCookie()->get(route('admin.dashboard'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas(SessionNotice::KEY, 'account_inactive');

        $this->assertGuest();
        $this->assertDatabaseMissing('sessions', ['user_id' => $webManager->id]);
    }

    public function test_a_revoked_web_manager_is_logged_out_on_its_status_and_not_on_the_idle_timeout(): void
    {
        $webManager = $this->signedInWebManager();

        // The session is stamped, then the account is revoked: both rules
        // would fire on the next request, and only the order of the two
        // middlewares decides which one does.
        $this->withSessionCookie()->get(route('admin.dashboard'))->assertOk();

        $webManager->status = AccountStatus::Nonaktif;
        $webManager->save();

        $this->travel(31)->minutes();

        $response = $this->withSessionCookie()->get(route('admin.dashboard'));

        // The status wins: the account was revoked, not merely idle.
        $response->assertRedirect(route('login'));
        $response->assertSessionHas(SessionNotice::KEY, 'account_inactive');

        // One forced logout, one audit row: the idle rule never ran.
        $this->assertSame(1, AuditLog::query()->where('action', 'keluar')->count());

        $this->assertSame(
            ['reason' => 'account_inactive'],
            AuditLog::query()->where('action', 'keluar')->sole()->after_value,
        );
    }

    public function test_web_manager_session_ends_after_thirty_inactive_minutes(): void
    {
        $webManager = $this->signedInWebManager();

        // The first authenticated request stamps the last activity.
        $this->withSessionCookie()->get(route('admin.dashboard'))->assertOk();

        $this->travel(30)->minutes();

        $response = $this->withSessionCookie()->get(route('admin.dashboard'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas(SessionNotice::KEY, 'idle_timeout');

        $this->assertGuest();
        $this->assertDatabaseMissing('sessions', ['user_id' => $webManager->id]);
    }

    public function test_active_web_manager_session_survives_activity_under_thirty_minutes(): void
    {
        $webManager = $this->signedInWebManager();

        $this->withSessionCookie()->get(route('admin.dashboard'))->assertOk();

        // The account keeps working: every request is under the limit away
        // from the one before it.
        $this->travel(29)->minutes();

        $this->withSessionCookie()->get(route('admin.dashboard'))->assertOk();

        $this->travel(29)->minutes();

        $this->withSessionCookie()->get(route('admin.dashboard'))->assertOk();

        $this->assertAuthenticatedAs($webManager);
        $this->assertDatabaseHas('sessions', ['user_id' => $webManager->id]);
        $this->assertNull(session()->get(SessionNotice::KEY));
    }

    public function test_other_roles_are_not_subject_to_the_thirty_minute_timeout(): void
    {
        foreach ([Role::Client, Role::Staff, Role::Manager, Role::Owner] as $role) {
            $user = User::factory()->create(['peran' => $role]);

            $this->signIn($user);

            $this->withSessionCookie()->get($this->landingFor($user))->assertOk();

            // The session is left alone for longer than the Web Manager's
            // limit: no other role has one.
            $this->travel(45)->minutes();

            $this->withSessionCookie()->get($this->landingFor($user))->assertOk();

            $this->assertAuthenticatedAs($user);
            $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);
            $this->assertNull(session()->get(SessionNotice::KEY));
        }
    }

    public function test_every_role_is_logged_out_when_its_account_is_revoked(): void
    {
        foreach (Role::cases() as $role) {
            $user = $role === Role::WebManager
                ? $this->enrolledWebManager()
                : User::factory()->create(['peran' => $role]);

            $this->signIn($user);

            $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);

            $user->status = AccountStatus::Nonaktif;
            $user->save();

            $response = $this->withSessionCookie()->get($this->landingFor($user));

            $response->assertRedirect(route('login'));
            $response->assertSessionHas(SessionNotice::KEY, 'account_inactive');

            $this->assertGuest();
            $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        }
    }

    public function test_idle_timeout_does_not_fire_before_thirty_minutes(): void
    {
        $webManager = $this->signedInWebManager();

        $this->withSessionCookie()->get(route('admin.dashboard'))->assertOk();

        // One second short of the limit: the session is still alive.
        $this->travel(29)->minutes();
        $this->travel(59)->seconds();

        $response = $this->withSessionCookie()->get(route('admin.dashboard'));

        $response->assertOk();

        $this->assertAuthenticatedAs($webManager);
        $this->assertDatabaseHas('sessions', ['user_id' => $webManager->id]);
        $this->assertNull(session()->get(SessionNotice::KEY));
    }

    public function test_web_manager_session_survives_indefinitely_while_it_keeps_acting(): void
    {
        $webManager = $this->signedInWebManager();

        // The session crosses the 30-minute mark again and again, and every
        // request in between refreshes the last activity.
        for ($step = 0; $step < 5; $step++) {
            $this->withSessionCookie()->get(route('admin.dashboard'))->assertOk();

            $this->travel(20)->minutes();
        }

        $this->withSessionCookie()->get(route('admin.dashboard'))->assertOk();

        $this->assertAuthenticatedAs($webManager);
        $this->assertDatabaseHas('sessions', ['user_id' => $webManager->id]);
        $this->assertNull(session()->get(SessionNotice::KEY));
    }

    public function test_guest_requests_are_never_affected_by_the_middleware(): void
    {
        // The public site: a guest is not an error.
        $this->get('/')->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();

        // A protected page sends the guest to the sign-in page — that is the
        // `auth` middleware, not the session security.
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->assertGuest();

        // Nothing was ended, so nothing was audited and nothing was said.
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertNull(session()->get(SessionNotice::KEY));
        $this->assertNull(session()->get(EnforceIdleTimeout::LAST_ACTIVITY_KEY));
    }

    public function test_pending_two_factor_state_is_not_disturbed_by_the_middleware(): void
    {
        $webManager = $this->enrolledWebManager();

        // The password is proven, the second factor is not: the visitor is a
        // guest until the code is accepted.
        $this->post('/signin', [
            'email' => $webManager->email,
            'password' => 'password',
        ])->assertRedirect(route('auth.two-factor.challenge'));

        $this->assertGuest();

        // The challenge page is a web request like any other, so the
        // middleware runs on it — and it must leave the pending state alone.
        $response = $this->withSessionCookie()->get(route('auth.two-factor.challenge'));

        $response->assertOk();

        $this->assertGuest();

        // The pending state survives: the visitor may still prove the code.
        $this->assertSame(
            $webManager->id,
            session()->get(TwoFactorController::PENDING_USER_ID_KEY),
        );

        // Nothing was ended, so nothing was audited and nothing was said.
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertNull(session()->get(SessionNotice::KEY));
        $this->assertNull(session()->get(EnforceIdleTimeout::LAST_ACTIVITY_KEY));
    }

    public function test_forced_logout_writes_a_keluar_audit_row_with_its_reason(): void
    {
        // The revoked account.
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->signIn($manager);

        $manager->status = AccountStatus::Nonaktif;
        $manager->save();

        $this->withSessionCookie()->get(route('dashboard'))->assertRedirect(route('login'));

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $manager->id,
            'actor_role' => 'manager',
            'action' => 'keluar',
            'entity' => 'akun',
            'entity_id' => $manager->id,
        ]);

        $log = AuditLog::query()->where('action', 'keluar')->sole();

        // The reason is in the payload, so the row tells the two forced
        // logouts apart.
        $this->assertSame(['reason' => 'account_inactive'], $log->after_value);
        $this->assertNull($log->before_value);

        // The idle timeout writes the same row with its own reason.
        $webManager = $this->signedInWebManager();

        $this->withSessionCookie()->get(route('admin.dashboard'))->assertOk();

        $this->travel(30)->minutes();

        $this->withSessionCookie()->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $webManager->id,
            'actor_role' => 'web_manager',
            'action' => 'keluar',
            'entity' => 'akun',
            'entity_id' => $webManager->id,
        ]);

        $log = AuditLog::query()
            ->where('action', 'keluar')
            ->where('actor_id', $webManager->id)
            ->sole();

        $this->assertSame(['reason' => 'idle_timeout'], $log->after_value);
        $this->assertNull($log->before_value);
    }

    public function test_a_failed_audit_write_leaves_the_revoked_account_signed_out(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->signIn($manager);

        $manager->status = AccountStatus::Nonaktif;
        $manager->save();

        $event = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails while the forced logout runs.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->withSessionCookie()->get(route('dashboard'));

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            Event::forget($event);
        }

        // The session ended before the audit write was attempted: the
        // revoked account is signed out and its session row is gone, even
        // though the request blew up. The reverse order would have left the
        // revoked account signed in.
        $this->assertGuest();
        $this->assertDatabaseMissing('sessions', ['user_id' => $manager->id]);
    }

    public function test_forced_logout_notice_is_rendered_in_both_languages(): void
    {
        // The revoked account.
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->signIn($manager);

        $manager->status = AccountStatus::Nonaktif;
        $manager->save();

        $this->withSessionCookie()->get(route('dashboard'))->assertRedirect(route('login'));

        // The sign-in page explains the forced logout, in the active language.
        $this->withSessionCookie()->get(route('login'))
            ->assertOk()
            ->assertSee('Akun Anda dinonaktifkan, sesi telah diakhiri.');

        // The idle timeout explains itself too.
        $webManager = $this->signedInWebManager();

        $this->withSessionCookie()->get(route('admin.dashboard'))->assertOk();

        $this->travel(30)->minutes();

        $this->withSessionCookie()->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->withSessionCookie()->get(route('login'))
            ->assertOk()
            ->assertSee('Sesi berakhir karena tidak ada aktivitas selama 30 menit.');
    }

    /**
     * Sign the account in, the way a browser does.
     *
     * The Web Manager signs in with two factors: the password only starts
     * the challenge, so the second factor has to be proven before the
     * account is authenticated at all.
     */
    private function signIn(User $user): void
    {
        $this->post('/signin', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect($user->role() === Role::WebManager
            ? route('auth.two-factor.challenge')
            : $this->landingFor($user));

        if ($user->role() === Role::WebManager) {
            $this->withSessionCookie()->post(route('auth.two-factor.challenge'), [
                'code' => $this->currentCode($user),
            ])->assertRedirect(route('admin.dashboard'));
        }
    }

    /**
     * A Web Manager account that has already enrolled its second factor.
     */
    private function enrolledWebManager(): User
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        TwoFactorService::enrol($webManager);

        $webManager->two_factor_confirmed_at = now();
        $webManager->save();

        return $webManager->fresh();
    }

    /**
     * A Web Manager account that is signed in.
     */
    private function signedInWebManager(): User
    {
        $webManager = $this->enrolledWebManager();

        $this->signIn($webManager);

        return $webManager;
    }

    /**
     * The code the Web Manager's authenticator app shows right now.
     */
    private function currentCode(User $webManager): string
    {
        return (new Google2FA)->getCurrentOtp((string) $webManager->fresh()->two_factor_secret);
    }

    /**
     * The landing page of the account's role.
     */
    private function landingFor(User $user): string
    {
        return match ($user->role()) {
            Role::Client => route('client.dashboard'),
            Role::Staff, Role::Manager => route('dashboard'),
            Role::Owner => route('owner.dashboard'),
            Role::WebManager => route('admin.dashboard'),
            // Vendors are accounts too (owner decision 2026-11-09): their
            // landing is their own portal.
            Role::Vendor => route('vendor.dashboard'),
        };
    }

    /**
     * Send the current session cookie, as a browser does on every request.
     *
     * The test client never resends response cookies, so each request would
     * otherwise start a fresh session id and never read the previous
     * request's row back.
     */
    private function withSessionCookie(): static
    {
        return $this->withCookies([session()->getName() => session()->getId()]);
    }
}
