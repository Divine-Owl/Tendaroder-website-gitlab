<?php

namespace Tests\Feature\WebManager;

use App\Audit\AuditLogger;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The audit register (concept/pages/web-manager.md:168-174).
 *
 * The register reads the `audit_logs` table and writes nothing: there is no
 * POST route under `/admin/audit` at all, so the read-only guarantee lives in
 * the routing layer. The filters narrow the list and never refuse it — an
 * unknown actor, entity or action falls back to "all".
 */
class AdminAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_is_newest_first_and_paginates_at_twenty_five(): void
    {
        $webManager = $this->webManager();

        // Twenty-six rows: one page holds twenty-five, the next holds one.
        for ($index = 1; $index <= 26; $index++) {
            $this->record($webManager, '2026-10-28 09:00:00', $index);
        }

        $page1 = $this->actingAs($webManager)->get(route('admin.audit.index'));

        $page1->assertOk();

        $rows = $page1->viewData('rows');

        $this->assertCount(25, $rows, 'The first page does not hold twenty-five rows.');
        $this->assertSame(26, $rows->total());

        // The newest is first: the timestamps never rise down the page.
        $timestamps = $rows->map(fn (AuditLog $row): int => $row->timestamp->getTimestamp());

        $this->assertSame(
            $timestamps->sortDesc()->values()->all(),
            $timestamps->all(),
            'The list is not newest first.',
        );

        $page2 = $this->actingAs($webManager)->get(route('admin.audit.index', ['page' => 2]));

        $page2->assertOk();

        $this->assertCount(1, $page2->viewData('rows'), 'The second page does not hold the one remaining row.');
    }

    public function test_the_actor_entity_and_action_filters_narrow(): void
    {
        $webManager = $this->webManager();
        $client = User::factory()->create(['peran' => Role::Client]);

        $this->record($webManager, '2026-10-28 09:00:00', 1, 'ubah', 'konten');
        $this->record($webManager, '2026-10-28 09:01:00', 2, 'backup', 'konfigurasi');
        $this->record($client, '2026-10-28 09:02:00', 3, 'ubah', 'konten');

        // The actor filter.
        $this->assertSame(1, $this->total(['aktor' => $client->id]));
        $this->assertSame(2, $this->total(['aktor' => $webManager->id]));

        // The entity filter.
        $this->assertSame(2, $this->total(['entitas' => 'konten']));
        $this->assertSame(1, $this->total(['entitas' => 'konfigurasi']));

        // The action filter.
        $this->assertSame(1, $this->total(['aksi' => 'backup']));
        $this->assertSame(2, $this->total(['aksi' => 'ubah']));

        // An unknown value falls back to "all" and never refuses the list.
        $this->assertSame(3, $this->total(['aktor' => 999999]));
        $this->assertSame(3, $this->total(['entitas' => 'bukan-entitas']));
        $this->assertSame(3, $this->total(['aksi' => 'bukan-aksi']));
    }

    public function test_the_period_filter_includes_both_ends(): void
    {
        $webManager = $this->webManager();

        // The first second of the period, a day inside it, and the last
        // second of the period.
        $this->record($webManager, '2026-10-01 00:00:00');
        $this->record($webManager, '2026-10-15 12:00:00');
        $this->record($webManager, '2026-10-31 23:59:59');

        // A row outside the period.
        $this->record($webManager, '2026-11-01 00:00:00');

        // Both ends are inclusive.
        $this->assertSame(3, $this->total(['dari' => '2026-10-01', 'sampai' => '2026-10-31']));

        // An inverted pair is swapped, never refused.
        $this->assertSame(3, $this->total(['dari' => '2026-10-31', 'sampai' => '2026-10-01']));

        // A single end narrows the list on its own.
        $this->assertSame(1, $this->total(['dari' => '2026-10-15', 'sampai' => '2026-10-15']));

        // An unreadable date is ignored.
        $this->assertSame(4, $this->total(['dari' => 'bukan-tanggal']));
    }

    public function test_the_my_actions_shortcut_shows_only_the_web_managers_rows(): void
    {
        $webManager = $this->webManager();
        $client = User::factory()->create(['peran' => Role::Client]);

        $this->record($webManager, '2026-10-28 09:00:00', 1);
        $this->record($client, '2026-10-28 09:01:00', 2);
        $this->record($client, '2026-10-28 09:02:00', 3);

        $response = $this->actingAs($webManager)->get(route('admin.audit.index', ['saya' => 1]));

        $response->assertOk();

        $this->assertSame(1, $response->viewData('rows')->total(), 'The shortcut shows more than the Web Manager\'s own rows.');
        $this->assertTrue($response->viewData('filters')['saya']);

        // The chip is on the screen and names itself.
        $this->assertStringContainsString('Aksi saya', $response->getContent());
    }

    public function test_the_audit_list_is_read_only_and_has_no_post_route(): void
    {
        $webManager = $this->webManager();

        // There is no POST route under `/admin/audit` at all: the guarantee
        // lives in the routing layer, not in a hidden button.
        $this->actingAs($webManager)
            ->post(route('admin.audit.index'))
            ->assertStatus(405);

        $response = $this->actingAs($webManager)->get(route('admin.audit.index'));

        $response->assertOk();

        // The register asks a question, it never submits a change: the filter
        // bar is a GET, and the only POST is the sign-out that ends the
        // session.
        $html = $this->withoutSignOut($response->getContent());

        $forms = substr_count($html, '<form');
        $getForms = substr_count($html, 'method="GET"');

        $this->assertGreaterThan(0, $forms, 'The filter bar is missing.');
        $this->assertSame($forms, $getForms, 'The audit view carries a form that is not a GET filter.');
        $this->assertStringNotContainsString('method="POST"', $html);
        $this->assertStringNotContainsString('method="post"', $html);
    }

    public function test_the_audit_list_is_the_web_managers_alone(): void
    {
        // A guest is sent to sign-in: the `auth` middleware answers before
        // the gate does. The check comes first, because `actingAs()` leaves
        // the account on the guard for the rest of the test.
        $this->get(route('admin.audit.index'))->assertRedirect(route('login'));

        $owner = User::factory()->create(['peran' => Role::Owner]);
        $manager = User::factory()->create(['peran' => Role::Manager]);

        // The Marketing Staff account whose Manager switched the Content
        // module's write on: it holds the ability the screen asks for and is
        // still not the platform role.
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Marketing,
            'izin_modul' => [
                Module::Content->value => ['read' => true, 'write' => true],
            ],
        ]);

        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($owner)->get(route('admin.audit.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.audit.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.audit.index'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.audit.index'))->assertForbidden();

        // Only the Web Manager is admitted.
        $this->actingAs($this->webManager())->get(route('admin.audit.index'))->assertOk();
    }

    public function test_the_list_resolves_actor_names_and_falls_back_to_the_id(): void
    {
        $webManager = $this->webManager();

        $gone = User::factory()->create([
            'peran' => Role::Client,
            'nama' => 'Akun Sudah Hilang',
        ]);

        $this->record($webManager, '2026-10-28 09:00:00', 1);
        $this->record($gone, '2026-10-28 09:01:00', 2);

        // The log outlives the account: the referent goes, the row stays.
        // The foreign key is switched off for the one statement, because a
        // live database would refuse to orphan the row — and the point of
        // the fallback is exactly that the row can be orphaned.
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            DB::table('users')->where('id', $gone->id)->delete();
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $response = $this->actingAs($webManager)->get(route('admin.audit.index'));

        $response->assertOk();

        $html = $response->getContent();

        // A live actor carries its name.
        $this->assertStringContainsString($webManager->nama, $html, 'The live actor has no name on the screen.');

        // A missing actor carries its id and the stored role slug.
        $this->assertStringContainsString('#'.$gone->id, $html, 'The missing actor has no id on the screen.');
        $this->assertStringNotContainsString('Akun Sudah Hilang', $html, 'The deleted account is still named.');
        $this->assertStringContainsString('client', $html, 'The stored role slug is missing.');
    }

    /**
     * Write one audit row at the given moment.
     *
     * The row is written through the house path — `AuditLogger::record()` —
     * so the test proves the register reads what the application writes.
     */
    private function record(
        User $actor,
        string $at,
        int $offsetMinutes = 0,
        string $action = 'ubah',
        string $entity = 'konfigurasi',
    ): AuditLog {
        $this->travelTo(Carbon::parse($at)->addMinutes($offsetMinutes));

        return AuditLogger::record($actor, $action, $entity);
    }

    /**
     * How many rows the register holds under the given filters.
     *
     * @param  array<string, mixed>  $filters
     */
    private function total(array $filters): int
    {
        $response = $this->actingAs($this->webManager())
            ->get(route('admin.audit.index', $filters));

        $response->assertOk();

        return $response->viewData('rows')->total();
    }

    /**
     * The Web Manager — the one role the platform screens belong to.
     */
    private function webManager(): User
    {
        return User::factory()->create(['peran' => Role::WebManager]);
    }
}
