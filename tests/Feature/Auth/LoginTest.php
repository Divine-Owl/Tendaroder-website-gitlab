<?php

namespace Tests\Feature\Auth;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\SessionTerminator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class LoginTest extends TestCase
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

    public function test_valid_credentials_authenticate_and_redirect_to_the_role_dashboard(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $response = $this->attemptSignIn($manager);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($manager);
    }

    public function test_incorrect_password_shows_email_or_password_salah(): void
    {
        $user = User::factory()->create();

        $response = $this->attemptSignIn($user, 'wrong-password');

        $response->assertSessionHasErrors(['email' => 'Email atau password salah']);
        $this->assertGuest();

        // The Indonesian copy renders first, the English directly beneath it.
        // The session cookie must ride along, as in a real browser: the test
        // client does not resend cookies, and without it this request starts
        // a brand-new session that never reads the errors flash back.
        $this->withSessionCookie()->get('/signin')
            ->assertSeeInOrder(['Email atau password salah', 'Email or password incorrect']);
    }

    public function test_inactive_account_shows_akun_anda_dinonaktifkan(): void
    {
        $user = User::factory()->create(['status' => AccountStatus::Nonaktif]);

        $response = $this->attemptSignIn($user);

        // Ruling 1: the password was proven, but the inactive branch must
        // also end the session it just created — the account may not stay
        // authenticated, and its session row may not survive.
        $this->assertGuest();
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);

        $response->assertSessionHasErrors(['email' => 'Akun Anda dinonaktifkan']);

        $this->withSessionCookie()->get('/signin')
            ->assertSeeInOrder(['Akun Anda dinonaktifkan', 'Your account is disabled']);
    }

    public function test_successful_sign_in_is_written_to_the_audit_log_with_action_masuk(): void
    {
        $user = User::factory()->create(['peran' => Role::Owner]);

        $this->attemptSignIn($user);

        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'actor_role' => 'owner',
            'action' => 'masuk',
            'entity' => 'akun',
            'entity_id' => $user->id,
        ]);

        // before/after payloads are stored verbatim, so the submitted
        // credential may never reach them.
        $log = AuditLog::query()->sole();

        $this->assertNull($log->before_value);
        $this->assertNull($log->after_value);
    }

    public function test_logout_ends_the_current_session_and_is_written_to_the_audit_log_with_action_keluar(): void
    {
        $user = User::factory()->create();
        $this->attemptSignIn($user);

        // A second "device" of the same user: a plain row in `sessions`.
        DB::table('sessions')->insert([
            'id' => 'other-device-session',
            'user_id' => $user->id,
            'payload' => 'other-device-payload',
            'last_activity' => time(),
        ]);

        $this->assertSame(2, $this->sessionRowsFor($user));

        // The session cookie must ride along: without it the request starts
        // a new session id, and the invalidation would never destroy the
        // signed-in session's own row.
        $response = $this->withSessionCookie()->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        // Only the current session ended; the other device stays signed in.
        $this->assertSame(1, $this->sessionRowsFor($user));
        $this->assertDatabaseHas('sessions', ['id' => 'other-device-session', 'user_id' => $user->id]);

        $this->assertDatabaseCount('audit_logs', 2);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'action' => 'keluar',
            'entity' => 'akun',
            'entity_id' => $user->id,
        ]);
    }

    public function test_terminate_all_sessions_removes_every_session_for_that_user(): void
    {
        $user = User::factory()->create();
        $this->attemptSignIn($user);

        DB::table('sessions')->insert([
            ['id' => 'device-a', 'user_id' => $user->id, 'payload' => 'payload-a', 'last_activity' => time()],
            ['id' => 'device-b', 'user_id' => $user->id, 'payload' => 'payload-b', 'last_activity' => time()],
        ]);

        $this->assertSame(3, $this->sessionRowsFor($user));

        SessionTerminator::terminateAllSessions($user);

        $this->assertSame(0, $this->sessionRowsFor($user));
    }

    public function test_terminate_all_sessions_leaves_another_users_sessions_intact(): void
    {
        $target = User::factory()->create();
        $other = User::factory()->create();

        $this->attemptSignIn($target);

        DB::table('sessions')->insert([
            ['id' => 'target-second-device', 'user_id' => $target->id, 'payload' => 'payload-target', 'last_activity' => time()],
            ['id' => 'other-session', 'user_id' => $other->id, 'payload' => 'payload-other', 'last_activity' => time()],
        ]);

        SessionTerminator::terminateAllSessions($target);

        $this->assertSame(0, $this->sessionRowsFor($target));
        $this->assertSame(1, $this->sessionRowsFor($other));
        $this->assertDatabaseHas('sessions', ['id' => 'other-session', 'user_id' => $other->id]);
    }

    public function test_email_is_matched_case_insensitively_and_trimmed(): void
    {
        $user = User::factory()->create(['email' => 'ratna@tendaroder.test']);

        $this->post('/signin', [
            'email' => '  Ratna@Tendaroder.Test  ',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_sign_in_redirects_to_the_role_landing_route_for_each_role(): void
    {
        $landings = [
            Role::Client->value => 'client.dashboard',
            Role::Staff->value => 'dashboard',
            Role::Manager->value => 'dashboard',
            Role::Owner->value => 'owner.dashboard',
        ];

        foreach ($landings as $role => $landing) {
            $user = User::factory()->create(['peran' => $role]);

            // A clean session matters: a stored intended URL legitimately
            // wins over the role landing (concept/pages/signin-register.md),
            // and the logout in between wipes the session data.
            $response = $this->attemptSignIn($user);

            $response->assertRedirect(route($landing));
            $this->assertAuthenticatedAs($user);

            $this->post('/logout');
            $this->assertGuest();
        }

        // The Web Manager is the exception: the password alone never
        // authenticates it, so its sign-in ends on the two-factor
        // enrolment page instead of the admin area. The admin landing is
        // reached only once the second factor is proven — TwoFactorTest
        // covers the completed challenge.
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $response = $this->attemptSignIn($webManager);

        $response->assertRedirect(route('auth.two-factor.enrol'));
        $this->assertGuest();
    }

    public function test_an_already_authenticated_visitor_is_redirected_to_their_role_landing(): void
    {
        $user = User::factory()->create(['peran' => Role::Owner]);

        $this->attemptSignIn($user);

        $this->get('/signin')->assertRedirect(route('owner.dashboard'));
    }

    public function test_the_english_companion_does_not_depend_on_the_indonesian_wording(): void
    {
        // The English line is resolved from the stable rule key, not from the
        // message text: a reworded Indonesian message still renders the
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
                        'email' => ['Email atau password salah (teks yang diubah)'],
                    ],
                ],
            ],
            LoginRequest::FAILURE_KEYS => ['email' => [LoginRequest::INVALID_CREDENTIALS_RULE]],
        ])->withSessionCookie()->get(route('login'))
            ->assertOk()
            ->assertSee('Email atau password salah (teks yang diubah)')
            ->assertSee('Email or password incorrect');
    }

    public function test_the_sign_in_form_labels_use_the_locked_label_role(): void
    {
        // The locked visual direction gives the "Label & navigasi" role
        // 13 px, 0.14em tracking and uppercase capitals.
        $this->get('/signin')
            ->assertOk()
            ->assertSee('block text-[13px] uppercase tracking-[0.14em]', false)
            ->assertDontSee('block text-sm', false);
    }

    public function test_a_failed_audit_write_leaves_the_visitor_signed_out(): void
    {
        $user = User::factory()->create();
        $this->attemptSignIn($user);

        $event = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails while the session is being ended.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->withSessionCookie()->post('/logout');

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            Event::forget($event);
        }

        // The session ends first, the audit row is written afterwards: a
        // failing audit write may turn the request into a 500, but the
        // visitor is signed out either way.
        $this->assertGuest();
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    }

    public function test_the_sign_in_route_refuses_the_eleventh_attempt_with_a_bilingual_notice(): void
    {
        $user = User::factory()->create();

        // Ten sign-in attempts a minute are answered as usual.
        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post('/signin', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertStatus(302);
        }

        $response = $this->post('/signin', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        // The eleventh attempt is refused: the password may not be guessed
        // without a limit.
        $response->assertStatus(429);

        // The refusal is bilingual: the Indonesian line first, its English
        // companion beneath it.
        $response->assertSeeInOrder([
            'Terlalu banyak permintaan. Silakan coba lagi sebentar lagi.',
            'Too many requests. Please try again in a moment.',
        ]);
    }

    /**
     * Submit the sign-in form for the given user with the factory password.
     */
    private function attemptSignIn(User $user, string $password = 'password'): TestResponse
    {
        return $this->post('/signin', [
            'email' => $user->email,
            'password' => $password,
        ]);
    }

    /**
     * Send the current session cookie, as a browser does on every request.
     *
     * The test client never resends response cookies, so each request would
     * otherwise start a fresh session id and never read the previous
     * request's row back from the `sessions` table.
     */
    private function withSessionCookie(): static
    {
        return $this->withCookies([session()->getName() => session()->getId()]);
    }

    /**
     * The number of live session rows bound to the user.
     */
    private function sessionRowsFor(User $user): int
    {
        return DB::table('sessions')->where('user_id', $user->id)->count();
    }
}
