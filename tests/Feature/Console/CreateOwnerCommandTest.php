<?php

namespace Tests\Feature\Console;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class CreateOwnerCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_an_owner_account(): void
    {
        $this->artisan('tendaroder:create-owner', $this->ownerOptions([
            '--email' => '  Owner@Tendaroder.Test ',
            '--telepon' => '0812-111-222',
        ]))
            ->expectsOutputToContain('Akun Owner berhasil dibuat')
            ->expectsOutputToContain('The Owner account was created successfully')
            ->assertSuccessful();

        $owner = User::query()->sole();

        $this->assertSame('Rani Sulastri', $owner->nama);
        // The stored values are the normalised ones, so the bootstrap account
        // and a later self-registered account cannot drift apart.
        $this->assertSame('owner@tendaroder.test', $owner->email);
        $this->assertSame('0812111222', $owner->telepon);
        $this->assertSame(Role::Owner, $owner->role());
        $this->assertSame(AccountStatus::Aktif, $owner->accountStatus());
    }

    public function test_command_prompts_for_a_missing_phone_number(): void
    {
        $options = $this->ownerOptions();

        unset($options['--telepon']);

        $this->artisan('tendaroder:create-owner', $options)
            ->expectsQuestion('Nomor telepon Owner / Owner phone number', '0812-333-444')
            ->assertSuccessful();

        $owner = User::query()->sole();

        $this->assertSame('0812333444', $owner->telepon);
        $this->assertSame(Role::Owner, $owner->role());
    }

    public function test_command_prompts_for_a_missing_password(): void
    {
        $options = $this->ownerOptions();

        unset($options['--password']);

        $this->artisan('tendaroder:create-owner', $options)
            ->expectsQuestion('Password Owner (minimal 8 karakter / at least 8 characters)', 'rahasia-panjang')
            ->assertSuccessful();

        $owner = User::query()->sole();

        // The prompted password is hashed like any other password.
        $this->assertNotSame('rahasia-panjang', $owner->password);
        $this->assertTrue(Hash::check('rahasia-panjang', $owner->password));
    }

    public function test_command_refuses_when_an_active_owner_already_exists(): void
    {
        User::factory()->create([
            'peran' => Role::Owner,
            'status' => AccountStatus::Aktif,
        ]);

        $this->artisan('tendaroder:create-owner', $this->ownerOptions())
            ->expectsOutputToContain('sudah ada akun Owner dengan status aktif')
            ->expectsOutputToContain('an active Owner account already exists')
            ->assertExitCode(Command::FAILURE);

        $this->assertSame(1, User::query()->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_command_creates_an_owner_when_the_existing_owner_is_nonaktif(): void
    {
        User::factory()->create([
            'peran' => Role::Owner,
            'status' => AccountStatus::Nonaktif,
        ]);

        $this->artisan('tendaroder:create-owner', $this->ownerOptions())
            ->assertSuccessful();

        $this->assertSame(2, User::query()->count());
        $this->assertSame(
            1,
            User::query()->where('status', AccountStatus::Aktif)->count(),
        );
    }

    public function test_created_owner_password_is_hashed(): void
    {
        $this->artisan('tendaroder:create-owner', $this->ownerOptions())
            ->doesntExpectOutputToContain('rahasia-panjang')
            ->assertSuccessful();

        $owner = User::query()->sole();

        // The stored value is a bcrypt hash, never the typed password.
        $this->assertNotSame('rahasia-panjang', $owner->password);
        $this->assertStringStartsWith('$2y$', $owner->password);
        $this->assertSame('bcrypt', password_get_info($owner->password)['algoName']);
        $this->assertTrue(Hash::check('rahasia-panjang', $owner->password));
    }

    public function test_command_writes_an_audit_log_entry(): void
    {
        $this->artisan('tendaroder:create-owner', $this->ownerOptions())
            ->assertSuccessful();

        $owner = User::query()->sole();
        $log = AuditLog::query()->sole();

        // The new Owner is the actor of its own creation.
        $this->assertSame($owner->id, $log->actor_id);
        $this->assertSame('owner', $log->actor_role->value);
        $this->assertSame('buat', $log->action);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($owner->id, $log->entity_id);
        $this->assertNull($log->before_value);
        $this->assertSame([
            'nama' => 'Rani Sulastri',
            'peran' => 'owner',
            'status' => 'aktif',
        ], $log->after_value);
    }

    public function test_audit_log_entry_never_contains_the_password(): void
    {
        $this->artisan('tendaroder:create-owner', $this->ownerOptions())
            ->assertSuccessful();

        $log = AuditLog::query()->sole();

        // The payload is stored verbatim, so no credential may reach it.
        $this->assertArrayNotHasKey('password', $log->after_value);

        $payload = json_encode([$log->before_value, $log->after_value]);

        $this->assertStringNotContainsString('rahasia-panjang', $payload);
        $this->assertStringNotContainsString('$2y$', $payload);
        $this->assertStringNotContainsString('password', strtolower($payload));
    }

    public function test_command_rejects_a_password_shorter_than_eight_characters(): void
    {
        $this->artisan('tendaroder:create-owner', $this->ownerOptions(['--password' => 'pendek']))
            ->expectsOutputToContain('Password minimal 8 karakter')
            ->expectsOutputToContain('The password must be at least 8 characters')
            ->assertExitCode(Command::FAILURE);

        $this->assertSame(0, User::query()->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_command_rejects_an_email_that_is_already_registered(): void
    {
        User::factory()->create(['email' => 'owner@tendaroder.test']);

        $this->artisan('tendaroder:create-owner', $this->ownerOptions())
            ->expectsOutputToContain('Email sudah terdaftar')
            ->expectsOutputToContain('This email is already registered')
            ->assertExitCode(Command::FAILURE);

        $this->assertSame(1, User::query()->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_command_rolls_back_the_owner_when_the_audit_write_fails(): void
    {
        $event = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the Owner row has been written.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->artisan('tendaroder:create-owner', $this->ownerOptions())
                ->expectsOutputToContain('Gagal: akun Owner tidak dapat dibuat')
                ->doesntExpectOutputToContain('Akun Owner berhasil dibuat')
                ->assertExitCode(Command::FAILURE);
        } finally {
            Event::forget($event);
        }

        // The account row and the audit row commit together or not at all: an
        // Owner without the audit row that records its creation would be a
        // live account the refusal rule keeps the command from repairing.
        $this->assertSame(0, User::query()->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * The command options, with the given overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function ownerOptions(array $overrides = []): array
    {
        return array_merge([
            '--name' => 'Rani Sulastri',
            '--email' => 'owner@tendaroder.test',
            '--telepon' => '0812111222',
            '--password' => 'rahasia-panjang',
        ], $overrides);
    }
}
