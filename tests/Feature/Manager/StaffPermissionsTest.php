<?php

namespace Tests\Feature\Manager;

use App\Enums\AccountStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Manager — the Ubah Izin Staff screen (concept/pages/staff-management.md).
 *
 * The screen changes a Staff account's sub-class and module toggles after
 * the account was created; nothing else on the account is editable there.
 */
class StaffPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The suite defaults to the `array` session driver. The bilingual
        // error assertions read the flashed failure keys back on a later
        // request, so the tests run the driver `.env` uses as well.
        config(['session.driver' => 'database']);
    }

    public function test_a_manager_can_change_a_staff_members_sub_class_and_permissions(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'nama' => 'Sari Wijaya',
            'sub_kelas_staff' => StaffSubclass::Keuangan,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        $response = $this->actingAs($manager)->post(
            route('manager.staff.permissions.update', $staff),
            $this->updatePayload(),
        );

        $response->assertRedirect(route('manager.staff.index'));

        $staff->refresh();

        // The two editable facts changed and took their ratified shape.
        $this->assertSame(StaffSubclass::AdminEvent, $staff->staffSubclass());
        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => true],
            Module::Vendor->value => ['read' => true, 'write' => false],
        ], $staff->izin_modul);

        // The audit vocabulary has no separate "edit permissions" action:
        // `ubah` on the `akun` entity is the correct mapping.
        $log = AuditLog::query()->where('action', 'ubah')->sole();

        // The actor is the Manager who made the change, never the account
        // whose permissions were changed.
        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame('ubah', $log->action);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($staff->id, $log->entity_id);

        // The row records the values as they were before the change.
        $this->assertSame([
            'sub_kelas_staff' => StaffSubclass::Keuangan->value,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ], $log->before_value);

        // And the values as applied.
        $this->assertSame([
            'sub_kelas_staff' => StaffSubclass::AdminEvent->value,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => true],
                Module::Vendor->value => ['read' => true, 'write' => false],
            ],
        ], $log->after_value);
    }

    public function test_the_edit_form_shows_the_current_permissions(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'nama' => 'Sari Wijaya',
            'sub_kelas_staff' => StaffSubclass::Keuangan,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
                Module::Budgeting->value => ['read' => false, 'write' => true],
            ],
        ]);

        $response = $this->actingAs($manager)->get(route('manager.staff.permissions.edit', $staff));

        $response->assertOk()
            // The screen identifies the account without offering to edit it.
            ->assertSee('Sari Wijaya')
            ->assertSee($staff->email);

        $html = $this->html($response->getContent());

        // The current sub-class is the selected option, and no other one is:
        // saving the form unchanged must not silently move the account.
        $this->assertTrue(
            str_contains($html, 'value="keuangan" selected'),
            'The account\'s current sub-class is not the selected option.',
        );
        $this->assertFalse(
            str_contains($html, 'value="vendor" selected')
                || str_contains($html, 'value="marketing" selected')
                || str_contains($html, 'value="admin_event" selected'),
            'A sub-class the account does not hold is rendered as selected.',
        );

        // The toggles render the account's actual permissions: the two it
        // holds are checked, the other six are not.
        foreach ([
            [Module::Event->value, 'read', true],
            [Module::Event->value, 'write', false],
            [Module::Vendor->value, 'read', false],
            [Module::Vendor->value, 'write', false],
            [Module::Budgeting->value, 'read', false],
            [Module::Budgeting->value, 'write', true],
            [Module::Content->value, 'read', false],
            [Module::Content->value, 'write', false],
        ] as [$module, $ability, $held]) {
            $toggle = "name=\"izin_modul[{$module}][{$ability}]\" value=\"1\" class=\"accent-ink\" checked";

            $this->assertTrue(
                str_contains($html, $toggle) === $held,
                "The {$module} {$ability} toggle does not render the account's current permission.",
            );
        }

        // Exactly two toggles are checked, so the form is not empty and it
        // does not over-grant either.
        $this->assertSame(2, substr_count($html, 'checked'));
    }

    public function test_a_revoked_staff_members_permissions_cannot_be_changed(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Keuangan,
            'status' => AccountStatus::Nonaktif,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        $response = $this->actingAs($manager)->post(
            route('manager.staff.permissions.update', $staff),
            $this->updatePayload(),
        );

        // The inactive guard answers with a silent redirect, exactly as the
        // revoke/reactivate actions do: there is nothing to record.
        $response->assertRedirect(route('manager.staff.index'));
        $response->assertSessionHasNoErrors();

        $staff->refresh();

        // The account keeps both facts: a revoked account's permissions may
        // not be edited until it is reactivated.
        $this->assertSame(StaffSubclass::Keuangan, $staff->staffSubclass());
        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => false],
        ], $staff->izin_modul);

        // And nothing was audited, because nothing changed.
        $this->assertDatabaseCount('audit_logs', 0);

        // The screen itself is closed to a revoked account too, so the rule
        // is not merely a hidden button.
        $this->actingAs($manager)
            ->get(route('manager.staff.permissions.edit', $staff))
            ->assertRedirect(route('manager.staff.index'));
    }

    public function test_the_staff_list_offers_the_permission_screen_for_active_staff_only(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $active = User::factory()->create([
            'peran' => Role::Staff,
            'status' => AccountStatus::Aktif,
        ]);
        $revoked = User::factory()->create([
            'peran' => Role::Staff,
            'status' => AccountStatus::Nonaktif,
        ]);

        $response = $this->actingAs($manager)->get(route('manager.staff.index'));

        $response->assertOk();

        $activeRow = $this->rowFor($response->getContent(), $active);
        $revokedRow = $this->rowFor($response->getContent(), $revoked);

        // The rows were found, so the assertions below are about the rows and
        // not about an empty string.
        $this->assertTrue($activeRow !== '', 'The active staff row was not found.');
        $this->assertTrue($revokedRow !== '', 'The revoked staff row was not found.');

        // An active account offers the screen, by its action and its URL.
        $this->assertTrue(
            str_contains($activeRow, 'Ubah Izin'),
            'The active staff row does not offer the Ubah Izin action.',
        );
        $this->assertTrue(
            str_contains($activeRow, route('manager.staff.permissions.edit', $active)),
            'The active staff row does not link to the permissions screen.',
        );

        // A revoked account does not: its permissions may not be edited until
        // it is reactivated, so the action must not even be offered.
        $this->assertFalse(
            str_contains($revokedRow, 'Ubah Izin'),
            'The revoked staff row offers the Ubah Izin action.',
        );
        $this->assertFalse(
            str_contains($revokedRow, route('manager.staff.permissions.edit', $revoked)),
            'The revoked staff row links to the permissions screen.',
        );
        $this->assertTrue(
            str_contains($revokedRow, 'Aktifkan kembali'),
            'The revoked staff row lost its reactivate action.',
        );
    }

    public function test_only_a_manager_may_change_staff_permissions(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Keuangan,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        foreach ([Role::Client, Role::Staff, Role::Owner, Role::WebManager] as $role) {
            $actor = User::factory()->create(['peran' => $role]);

            $this->actingAs($actor)
                ->get(route('manager.staff.permissions.edit', $staff))
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('manager.staff.permissions.update', $staff), $this->updatePayload())
                ->assertForbidden();
        }

        // No forged request changed anything, and none was audited.
        $staff->refresh();

        $this->assertSame(StaffSubclass::Keuangan, $staff->staffSubclass());
        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => false],
        ], $staff->izin_modul);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    #[DataProvider('nonStaffRoles')]
    public function test_a_manager_cannot_change_the_permissions_of_a_non_staff_account(Role $role): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        // The target carries a sub-class and a permission map on purpose, so
        // a change is detectable: the columns exist for every account, and a
        // crafted request must leave them exactly as they were.
        $target = User::factory()->create([
            'peran' => $role,
            'sub_kelas_staff' => StaffSubclass::Marketing,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        // The policy refuses any target that is not a Staff account, on the
        // form and on the submit alike.
        $this->actingAs($manager)
            ->get(route('manager.staff.permissions.edit', $target))
            ->assertForbidden();

        $this->actingAs($manager)
            ->post(route('manager.staff.permissions.update', $target), $this->updatePayload())
            ->assertForbidden();

        $target->refresh();

        $this->assertSame($role, $target->role());
        $this->assertSame(StaffSubclass::Marketing, $target->staffSubclass());
        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => false],
        ], $target->izin_modul);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * The four accounts a Manager may never reach through this screen.
     *
     * @return array<string, array{Role}>
     */
    public static function nonStaffRoles(): array
    {
        return [
            'owner' => [Role::Owner],
            'client' => [Role::Client],
            'another manager' => [Role::Manager],
            'web manager' => [Role::WebManager],
        ];
    }

    public function test_a_crafted_payload_cannot_change_the_other_account_fields(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'nama' => 'Sari Wijaya',
            'email' => 'sari@tendaroder.test',
            'telepon' => '0812333444',
            'sub_kelas_staff' => StaffSubclass::Keuangan,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        // The password as stored before the attempt. It is a hash, and a
        // failing assertion must not render it.
        $passwordBefore = $staff->password;

        $response = $this->actingAs($manager)->post(
            route('manager.staff.permissions.update', $staff),
            $this->updatePayload([
                'nama' => 'Nama Palsu',
                'email' => 'palsu@tendaroder.test',
                'telepon' => '089999999999',
                'password' => 'password-palsu',
                'password_confirmation' => 'password-palsu',
                // An account above the Manager's own level.
                'peran' => Role::Manager->value,
            ]),
        );

        // The request is accepted: the extra fields are ignored, not refused,
        // so the screen's own two fields still apply.
        $response->assertRedirect(route('manager.staff.index'));

        $staff->refresh();

        $this->assertTrue($staff->nama === 'Sari Wijaya', 'The crafted payload changed the name.');
        $this->assertTrue($staff->email === 'sari@tendaroder.test', 'The crafted payload changed the email.');
        $this->assertTrue($staff->telepon === '0812333444', 'The crafted payload changed the phone number.');
        $this->assertTrue($staff->role() === Role::Staff, 'The crafted payload changed the role.');
        $this->assertTrue(
            $staff->password === $passwordBefore,
            'The crafted payload rewrote the password.',
        );
        $this->assertTrue(
            Hash::check('password', $staff->password),
            'The account no longer accepts the password it had before.',
        );

        // The two fields the screen does offer were still applied.
        $this->assertSame(StaffSubclass::AdminEvent, $staff->staffSubclass());
        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => true],
            Module::Vendor->value => ['read' => true, 'write' => false],
        ], $staff->izin_modul);
    }

    public function test_an_unknown_module_key_is_refused(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Keuangan,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        $response = $this->actingAs($manager)->post(
            route('manager.staff.permissions.update', $staff),
            $this->updatePayload([
                'izin_modul' => [
                    Module::Event->value => ['read' => '1', 'write' => '0'],
                    // `admin` is not one of the four known modules.
                    'admin' => ['read' => '1'],
                ],
            ]),
        );

        $response->assertRedirect(route('manager.staff.permissions.edit', $staff));
        $response->assertSessionHasErrors([
            'izin_modul' => 'Hanya modul Event, Vendor, Anggaran, Laporan, dan Konten yang diizinkan',
        ]);

        // The refusal is shown inline, in both languages.
        $this->withSessionCookie()
            ->get(route('manager.staff.permissions.edit', $staff))
            ->assertOk()
            ->assertSeeInOrder([
                'Hanya modul Event, Vendor, Anggaran, Laporan, dan Konten yang diizinkan',
                'Only the Event, Vendor, Budgeting, Reports and Content modules are allowed',
            ]);

        // The unknown key never reached the account, and nothing was audited.
        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => false],
        ], $staff->refresh()->izin_modul);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_crafted_laporan_write_is_refused(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Keuangan,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        // The payload attempts to grant Laporan read AND write. The reports
        // surface has no mutation, so `laporan.write` is refused server-side;
        // the stored map carries the read only.
        $response = $this->actingAs($manager)->post(
            route('manager.staff.permissions.update', $staff),
            $this->updatePayload([
                'izin_modul' => [
                    Module::Event->value => ['read' => '1', 'write' => '0'],
                    'laporan' => ['read' => '1', 'write' => '1'],
                ],
            ]),
        );

        $response->assertRedirect(route('manager.staff.index'));

        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => false],
            'laporan' => ['read' => true, 'write' => false],
        ], $staff->refresh()->izin_modul);

        // The toggle is read-only, so granting it is a real change and is
        // audited; the write is dropped, not stored.
        $log = AuditLog::query()->where('action', 'ubah')->sole();
        $this->assertArrayHasKey('laporan', $log->after_value['izin_modul']);
        $this->assertFalse($log->after_value['izin_modul']['laporan']['write']);
    }

    public function test_the_permission_change_rolls_back_when_the_audit_write_fails(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Keuangan,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        $event = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the account row has been updated.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($manager)->post(
                route('manager.staff.permissions.update', $staff),
                $this->updatePayload(),
            );

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            Event::forget($event);
        }

        // The change and the audit row commit together or not at all: a
        // permission change that was never audited is exactly what the audit
        // log exists to prevent.
        $staff->refresh();

        $this->assertSame(StaffSubclass::Keuangan, $staff->staffSubclass());
        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => false],
        ], $staff->izin_modul);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * A permissions payload, with the given overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function updatePayload(array $overrides = []): array
    {
        return array_merge([
            'sub_kelas_staff' => StaffSubclass::AdminEvent->value,
            'izin_modul' => [
                Module::Event->value => ['read' => '1', 'write' => '1'],
                Module::Vendor->value => ['read' => '1', 'write' => '0'],
            ],
        ], $overrides);
    }

    /**
     * The response body with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
    }

    /**
     * The rendered table row of one staff member, or an empty string when no
     * row carries the account's email.
     *
     * The row is isolated so a presence assertion is about that account's row
     * and not about the whole page, where another row could satisfy it.
     */
    private function rowFor(string $content, User $member): string
    {
        foreach (explode('<tr', $this->html($content)) as $row) {
            if (str_contains($row, $member->email)) {
                return $row;
            }
        }

        return '';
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
