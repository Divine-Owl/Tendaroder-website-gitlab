<?php

namespace Tests\Feature\WebManager;

use App\Enums\Role;
use App\Http\Requests\Auth\InitialPasswordRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The temporary first password (concept/pages/web-manager.md:123).
 *
 * The Web Manager sets the first password of the accounts it creates and
 * resets; the account must replace it before it may work. The middleware
 * sends the account to the change screen, and the screen clears the flag.
 */
class InitialPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The suite defaults to the `array` session driver, which never keeps
        // a session between two requests. The bilingual error assertions read
        // the flashed failure keys back on a later request, so the tests run
        // the driver `.env` uses as well.
        config(['session.driver' => 'database']);
    }

    public function test_the_first_sign_in_is_redirected_to_the_change_screen(): void
    {
        $client = $this->flaggedClient();

        // The flag is set, so every other screen is out of reach: the
        // account lands on the change screen.
        $response = $this->actingAs($client)->get(route('dashboard'));

        $response->assertRedirect(route('password.awal.edit'));

        // The change screen itself is reachable — otherwise the account
        // would be trapped.
        $this->actingAs($client)
            ->get(route('password.awal.edit'))
            ->assertOk()
            ->assertSee('Ganti kata sandi awal');
    }

    #[DataProvider('landingRoutes')]
    public function test_changing_the_password_clears_the_flag_and_returns_to_the_landing(Role $role, string $landing): void
    {
        $account = $this->flaggedAccount($role);

        $response = $this->actingAs($account)->post(route('password.awal.update'), [
            'password_awal' => 'kata-sandi-baru',
            'password_awal_confirmation' => 'kata-sandi-baru',
        ]);

        $response->assertRedirect(route($landing));

        $account->refresh();

        // The flag is cleared, and the new password is the one that counts.
        $this->assertFalse($account->mustChangePassword());
        $this->assertTrue(Hash::check('kata-sandi-baru', $account->password));

        // The change is audited, and the row names the change without
        // carrying the password itself.
        $log = AuditLog::query()->where('action', 'ubah')->sole();

        $this->assertSame($account->id, $log->actor_id);
        $this->assertSame($role, $log->actor_role);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($account->id, $log->entity_id);
        $this->assertSame(['harus_ganti_password' => true], $log->before_value);
        $this->assertSame([
            'kata_sandi' => 'diganti',
            'harus_ganti_password' => false,
        ], $log->after_value);

        $this->assertArrayNotHasKey('password', $log->after_value);
        $this->assertArrayNotHasKey('password_awal', $log->after_value);
    }

    /**
     * The role and the landing page each kind returns to.
     *
     * @return array<string, array{Role, string}>
     */
    public static function landingRoutes(): array
    {
        return [
            'client' => [Role::Client, 'client.dashboard'],
            'staff' => [Role::Staff, 'dashboard'],
            'manager' => [Role::Manager, 'dashboard'],
        ];
    }

    public function test_the_new_password_must_differ_from_the_current_one(): void
    {
        $client = $this->flaggedClient();

        $response = $this->actingAs($client)->post(route('password.awal.update'), [
            // The password the account already holds.
            'password_awal' => 'password',
            'password_awal_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('password_awal');

        // The failure is remembered by its stable copy key, so the screen
        // renders the English companion without comparing a message string.
        $this->assertSame(
            [InitialPasswordRequest::SAME_PASSWORD_KEY],
            session(InitialPasswordRequest::FAILURE_KEYS)['password_awal'] ?? null,
        );

        // The refusal is shown on the screen, in both languages.
        $this->withSessionCookie()
            ->get(route('password.awal.edit'))
            ->assertOk()
            ->assertSeeInOrder([
                'Kata sandi baru harus berbeda dari kata sandi sekarang.',
                'The new password must differ from the current one.',
            ]);

        // Nothing changed: the flag still stands and the password is the one
        // the account had.
        $client->refresh();

        $this->assertTrue($client->mustChangePassword());
        $this->assertTrue(Hash::check('password', $client->password));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_change_screen_is_closed_to_an_account_without_the_flag(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        $response = $this->actingAs($client)->get(route('password.awal.edit'));

        $response->assertRedirect(route('client.dashboard'));

        // The submit is closed too: an account with nothing to change may not
        // rewrite its password here.
        $submit = $this->actingAs($client)->post(route('password.awal.update'), [
            'password_awal' => 'kata-sandi-baru',
            'password_awal_confirmation' => 'kata-sandi-baru',
        ]);

        $submit->assertRedirect(route('client.dashboard'));

        $client->refresh();

        $this->assertTrue(Hash::check('password', $client->password));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * A Client account that still carries its initial password.
     */
    private function flaggedClient(): User
    {
        return $this->flaggedAccount(Role::Client);
    }

    /**
     * An account of the given role that still carries its initial password.
     *
     * The flag is not fillable, so it is written explicitly — exactly as
     * the controllers write it.
     */
    private function flaggedAccount(Role $role): User
    {
        $account = User::factory()->create(['peran' => $role]);

        $account->harus_ganti_password = true;
        $account->save();

        return $account;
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
