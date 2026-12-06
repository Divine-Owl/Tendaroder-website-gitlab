<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_client_account_and_logs_it_in(): void
    {
        $response = $this->post('/register', $this->validRegistration([
            'email' => '  Ratna@Tendaroder.Test  ',
            'telepon' => '0812-111',
        ]));

        $response->assertRedirect(route('booking'));

        $user = User::query()->sole();

        $this->assertSame(Role::Client, $user->role());
        // The stored values are the normalised ones: the email is lower-cased
        // and trimmed, the phone keeps its digits only.
        $this->assertSame('ratna@tendaroder.test', $user->email);
        $this->assertSame('0812111', $user->telepon);
        $this->assertTrue(Hash::check('rahasia-panjang', $user->password));

        $this->assertAuthenticatedAs($user);

        // The redirect target is protected, so the session cookie must ride
        // along, as a browser does on every request: the test client never
        // resends cookies, and without it this request starts a fresh
        // session that never reads the sign-in back.
        $this->withSessionCookie()->get('/booking')
            ->assertOk()
            // The booking form shows the account's email and phone, as text
            // (concept/pages/booking.md:25-26); the name is not one of the
            // form's fields, so the assertion follows the form.
            ->assertSee($user->email);
    }

    public function test_registration_stores_the_submitted_name(): void
    {
        $response = $this->post('/register', $this->validRegistration([
            'nama' => 'Ratna SARI',
        ]));

        $response->assertRedirect(route('booking'));

        $user = User::query()->sole();

        // The name is the one the visitor typed, not the email's local part.
        $this->assertSame('Ratna SARI', $user->nama);

        // The audit row records the same name.
        $log = AuditLog::query()->sole();

        $this->assertSame('Ratna SARI', $log->after_value['nama']);
    }

    public function test_registration_trims_the_name(): void
    {
        $this->post('/register', $this->validRegistration([
            'nama' => '  Ratna  ',
        ]));

        $user = User::query()->sole();

        $this->assertSame('Ratna', $user->nama);
    }

    public function test_registration_requires_a_name(): void
    {
        $payload = $this->validRegistration();

        unset($payload['nama']);

        $response = $this->post('/register', $payload);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['nama' => 'Nama wajib diisi']);

        // No account was created, and the visitor is still a guest.
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();
    }

    public function test_registration_refuses_a_whitespace_only_name(): void
    {
        $response = $this->post('/register', $this->validRegistration([
            'nama' => '   ',
        ]));

        $response->assertSessionHasErrors(['nama' => 'Nama wajib diisi']);

        // The name was refused, not stored as an empty string.
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();
    }

    public function test_registration_refuses_an_over_length_name(): void
    {
        // The column is `varchar(255)`: an over-length name is refused by
        // the form, with the bilingual copy, and never reaches the database
        // as a 500.
        $response = $this->post('/register', $this->validRegistration([
            'nama' => str_repeat('a', 256),
        ]));

        $response->assertSessionHasErrors(['nama' => 'Nama maksimal 255 karakter']);
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();

        $this->withSessionCookie()->get('/register')
            ->assertOk()
            ->assertSee('name="nama"', false)
            ->assertSee('Nama maksimal 255 karakter');
    }

    public function test_registration_refuses_a_non_string_name(): void
    {
        // An array passes `required`; the `string` rule is what refuses it,
        // so the cast in `createAccount()` never sees an array.
        $response = $this->post('/register', $this->validRegistration([
            'nama' => ['Ratna'],
        ]));

        $response->assertSessionHasErrors(['nama' => 'Nama tidak valid']);
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();
    }

    public function test_password_shorter_than_eight_characters_is_rejected(): void
    {
        $response = $this->post('/register', $this->validRegistration([
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]));

        $response->assertSessionHasErrors('password');
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();
    }

    public function test_password_confirmation_must_match(): void
    {
        $response = $this->post('/register', $this->validRegistration([
            'password_confirmation' => 'rahasia-panjang-lain',
        ]));

        $response->assertSessionHasErrors('password');
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();
    }

    public function test_duplicate_email_is_rejected_inline(): void
    {
        User::factory()->create(['email' => 'ratna@tendaroder.test']);

        $response = $this->post('/register', $this->validRegistration());

        $response->assertSessionHasErrors('email');
        $this->assertSame(1, User::query()->count());
        $this->assertGuest();
    }

    public function test_duplicate_telepon_is_rejected_inline(): void
    {
        User::factory()->create(['telepon' => '0812111']);

        $response = $this->post('/register', $this->validRegistration());

        $response->assertSessionHasErrors('telepon');
        $this->assertSame(1, User::query()->count());
        $this->assertGuest();
    }

    public function test_telepon_variants_do_not_create_two_accounts(): void
    {
        User::factory()->create(['telepon' => '0812111']);

        // The phone is normalised before the unique rule runs, so the
        // punctuated spelling is the same number as the stored one.
        $response = $this->post('/register', $this->validRegistration([
            'telepon' => '0812-111',
        ]));

        $response->assertSessionHasErrors('telepon');
        $this->assertSame(1, User::query()->count());
        $this->assertGuest();
    }

    public function test_registration_is_written_to_the_audit_log_with_action_daftar(): void
    {
        $this->post('/register', $this->validRegistration());

        $user = User::query()->sole();

        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'actor_role' => 'client',
            'action' => 'daftar',
            'entity' => 'akun',
            'entity_id' => $user->id,
        ]);

        // The payload is stored verbatim, so no credential may reach it.
        $log = AuditLog::query()->sole();

        $this->assertNull($log->before_value);
        $this->assertArrayNotHasKey('password', $log->after_value);
        $this->assertArrayNotHasKey('password_confirmation', $log->after_value);
        $this->assertSame('ratna@tendaroder.test', $log->after_value['email']);
    }

    public function test_email_variants_do_not_create_two_accounts(): void
    {
        // Another request commits the same account while this request is
        // inserting: the form validation cannot see it, only the database
        // index can. The conflict is forced at the index level; the
        // normalisation itself is asserted by the stored values in
        // `test_registration_creates_a_client_account_and_logs_it_in`.
        //
        // The conflicting row is written on a second connection: the request
        // below runs inside a transaction, and a row written on the same
        // connection would be rolled back with it. The second connection
        // commits on its own, exactly as another request would.
        $this->configureSecondConnection();

        // The row the other request committed is cleaned up explicitly: the
        // `RefreshDatabase` transaction cannot roll it back. The cleanup is
        // registered as a teardown callback, because the request's failed
        // insert holds a lock on the conflicting record until the
        // transaction ends — a delete inside the test would wait for that
        // lock and time out. The callback runs after the rollback.
        $this->beforeApplicationDestroyed(function (): void {
            DB::connection('register_probe')->table('users')
                ->where('email', 'ratna@tendaroder.test')
                ->delete();

            DB::purge('register_probe');
        });

        $event = 'eloquent.creating: '.User::class;

        User::creating(function () {
            DB::connection('register_probe')->table('users')->insert([
                'nama' => 'Ratna',
                'email' => 'ratna@tendaroder.test',
                'telepon' => '089999999999',
                'password' => 'hashed-password',
                'peran' => 'client',
                'status' => 'aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        try {
            $response = $this->post('/register', $this->validRegistration([
                'email' => 'Ratna@Tendaroder.Test ',
            ]));

            // The database rejected the second insert, so the response is an
            // ordinary inline validation error and never a 500.
            $response->assertSessionHasErrors('email');
            $response->assertRedirect(route('register'));

            // The other request's account survived: the count is read
            // through a fresh connection, because the test's own connection
            // holds a read view that cannot see a row another connection
            // committed after it (MariaDB's REPEATABLE READ).
            $this->assertSame(1, $this->committedUserCount());
            $this->assertGuest();

            // The error is an ordinary inline one, in both languages.
            $this->withSessionCookie()->get('/register')
                ->assertOk()
                ->assertSeeInOrder(['Email sudah terdaftar', 'This email is already registered']);
        } finally {
            Event::forget($event);
        }
    }

    public function test_registration_rolls_back_when_the_audit_write_fails(): void
    {
        $event = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the account row has been written.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->post('/register', $this->validRegistration());

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            Event::forget($event);
        }

        // The account row and the audit row commit together or not at all: a
        // live account whose creation was never audited is exactly what the
        // audit log exists to prevent.
        $this->assertSame(0, User::query()->count());
        $this->assertDatabaseCount('audit_logs', 0);

        // And the sign-in happens after the commit: a failed audit never
        // leaves a signed-in account behind.
        $this->assertGuest();
    }

    public function test_registration_redirects_to_the_stored_intended_destination(): void
    {
        // A guest asks for a protected page: the auth middleware stores it
        // as the intended destination.
        $this->get('/dashboard')->assertRedirect(route('login'));

        $response = $this->withSessionCookie()->post('/register', $this->validRegistration());

        $response->assertRedirect(route('dashboard'));
    }

    public function test_an_integrity_violation_on_another_index_is_rethrown(): void
    {
        $existing = User::factory()->create();

        $event = 'eloquent.creating: '.User::class;

        User::creating(function (User $user) use ($existing) {
            $user->id = $existing->id;
        });

        try {
            $this->withoutExceptionHandling();

            $this->post('/register', $this->validRegistration());

            $this->fail('The database failure was swallowed.');
        } catch (QueryException $exception) {
            // An integrity violation, but on the primary key — not on one of
            // the two unique indexes the form knows about.
            $this->assertSame('23000', (string) $exception->getCode());
            $this->assertStringContainsString('PRIMARY', $exception->getMessage());
        } finally {
            Event::forget($event);
        }
    }

    public function test_a_database_failure_that_is_not_an_integrity_violation_is_rethrown(): void
    {
        $event = 'eloquent.creating: '.User::class;

        User::creating(function (User $user) {
            // Too long for the column: a data error, not a unique-key
            // violation.
            $user->telepon = str_repeat('8', 300);
        });

        try {
            $this->withoutExceptionHandling();

            $this->post('/register', $this->validRegistration());

            $this->fail('The database failure was swallowed.');
        } catch (QueryException $exception) {
            $this->assertNotSame('23000', (string) $exception->getCode());
            $this->assertStringContainsString('telepon', $exception->getMessage());
        } finally {
            Event::forget($event);
        }
    }

    public function test_registration_errors_show_the_indonesian_copy_with_the_english_companion(): void
    {
        $this->post('/register', $this->validRegistration([
            'email' => 'bukan-email',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]))->assertSessionHasErrors(['email', 'password']);

        // The session cookie must ride along, as in a real browser: without
        // it this request starts a fresh session that never reads the
        // errors back.
        $this->withSessionCookie()->get('/register')
            ->assertOk()
            ->assertSeeInOrder(['Format email tidak valid', 'The email format is invalid'])
            ->assertSeeInOrder(['Password minimal 8 karakter', 'The password must be at least 8 characters']);
    }

    public function test_an_over_long_value_is_rejected_inline(): void
    {
        // The columns are `varchar(255)`: an over-length value is refused by
        // the form, with the bilingual copy, and never reaches the database
        // as a 500.
        $response = $this->post('/register', $this->validRegistration([
            'email' => str_repeat('a', 250).'@tendaroder.test',
        ]));

        $response->assertSessionHasErrors(['email' => 'Email maksimal 255 karakter']);
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();

        $this->withSessionCookie()->get('/register')
            ->assertOk()
            ->assertSeeInOrder([
                'Email maksimal 255 karakter',
                'The email may be at most 255 characters',
            ]);

        $response = $this->post('/register', $this->validRegistration([
            'telepon' => str_repeat('8', 300),
        ]));

        $response->assertSessionHasErrors(['telepon' => 'Nomor telepon maksimal 255 karakter']);
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();

        $this->withSessionCookie()->get('/register')
            ->assertOk()
            ->assertSeeInOrder([
                'Nomor telepon maksimal 255 karakter',
                'The phone number may be at most 255 characters',
            ]);
    }

    public function test_the_registration_form_labels_use_the_locked_label_role(): void
    {
        // The locked visual direction gives the "Label & navigasi" role
        // 13 px, 0.14em tracking and uppercase capitals.
        $this->get('/register')
            ->assertOk()
            ->assertSee('block text-[13px] uppercase tracking-[0.14em]', false)
            ->assertDontSee('block text-sm', false);
    }

    /**
     * A registration payload, with the given overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validRegistration(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Ratna',
            'email' => 'ratna@tendaroder.test',
            'telepon' => '0812111',
            'password' => 'rahasia-panjang',
            'password_confirmation' => 'rahasia-panjang',
            'terms' => '1',
        ], $overrides);
    }

    /**
     * Open a second connection to the same database.
     *
     * The registration runs inside a transaction: a row written on the same
     * connection would be rolled back with it, so the simulated other
     * request needs a connection of its own.
     */
    private function configureSecondConnection(): void
    {
        config([
            'database.connections.register_probe' => config('database.connections.mysql'),
        ]);
    }

    /**
     * The number of committed user rows, read through a fresh connection.
     *
     * The test's own connection holds a read view that cannot see a row
     * another connection committed after it (MariaDB's REPEATABLE READ), so
     * the committed state is read through a connection of its own.
     */
    private function committedUserCount(): int
    {
        DB::purge('register_probe');

        return DB::connection('register_probe')->table('users')->count();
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
