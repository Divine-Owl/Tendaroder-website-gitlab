<?php

namespace Tests\Feature\Reports;

use App\Audit\AuditLogger;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The Owner's audit log (concept/08-reports-audit.md:96-115,
 * concept/pages/owner-audit.md).
 *
 * The screen reads the append-only log and writes nothing: there is no edit
 * control, no delete control and no POST route, so the log is immutable from
 * the application's side as well as from the database's. The rows are created
 * through `AuditLogger::record()` — the one write path every action in the
 * application goes through — so the screen reads what the application writes.
 */
class AuditLogViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_owner_reads_the_log_newest_first(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 09:00:00');
        AuditLogger::record($budi, 'buat', 'event', 1, null, ['marker' => 'row-satu']);

        Carbon::setTestNow('2026-10-27 10:00:00');
        AuditLogger::record($budi, 'ubah', 'event', 2, null, ['marker' => 'row-dua']);

        Carbon::setTestNow('2026-10-27 11:00:00');
        AuditLogger::record($budi, 'hapus', 'event', 3, null, ['marker' => 'row-tiga']);

        $response = $this->actingAs($owner)->get('/owner/audit');

        $response->assertOk();

        $this->assertSame(
            ['row-tiga', 'row-dua', 'row-satu'],
            $this->markers($response->getContent()),
        );
    }

    public function test_two_rows_in_the_same_second_have_a_stable_order(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 14:05:33');

        for ($row = 1; $row <= 26; $row++) {
            AuditLogger::record($budi, 'buat', 'event', $row, null, ['marker' => sprintf('row-%02d', $row)]);
        }

        $first = $this->actingAs($owner)->get('/owner/audit');
        $first->assertOk();

        $second = $this->actingAs($owner)->get('/owner/audit?page=2');
        $second->assertOk();

        // The higher id comes first: the second key is not decoration, a row
        // must not be seen twice because two rows share a second.
        $expected = [];

        for ($row = 26; $row >= 2; $row--) {
            $expected[] = sprintf('row-%02d', $row);
        }

        $this->assertSame($expected, $this->markers($first->getContent()));
        $this->assertSame(['row-01'], $this->markers($second->getContent()));
    }

    public function test_the_columns_carry_the_time_actor_role_action_entity_and_id(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager, 12);

        Carbon::setTestNow('2026-10-27 14:05:33');
        AuditLogger::record($budi, 'setujui', 'budget', 42);

        $response = $this->actingAs($owner)->get('/owner/audit');

        $response->assertOk();

        $rendered = $this->text($response->getContent());

        $this->assertStringContainsString('27 Oktober 2026, 14:05:33', $rendered);
        $this->assertStringContainsString('#12 — Budi', $rendered);
        $this->assertStringContainsString('Manager', $rendered);
        $this->assertStringContainsString('Setujui', $rendered);
        $this->assertStringContainsString('Budget #42', $rendered);
    }

    public function test_an_actor_that_no_longer_exists_still_renders_its_id_and_role(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $gone = $this->account('Hilang', Role::WebManager, 99);

        Carbon::setTestNow('2026-10-27 14:05:33');
        AuditLogger::record($gone, 'backup', 'konfigurasi');

        $this->forget($gone);

        $response = $this->actingAs($owner)->get('/owner/audit');

        $response->assertOk();

        $rendered = $this->text($response->getContent());

        // The log describes the act even when the account is gone: the id and
        // the stored role survive, the name does not exist to be read.
        $this->assertStringContainsString('#99', $rendered);
        $this->assertStringContainsString('Web Manager', $rendered);
    }

    public function test_the_actor_filter_narrows_to_one_account(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);
        $sari = $this->account('Sari', Role::Manager);

        Carbon::setTestNow('2026-10-27 09:00:00');
        AuditLogger::record($budi, 'buat', 'event', 1, null, ['marker' => 'row-budi']);

        Carbon::setTestNow('2026-10-27 10:00:00');
        AuditLogger::record($sari, 'buat', 'event', 2, null, ['marker' => 'row-sari']);

        $response = $this->actingAs($owner)->get('/owner/audit?actor='.$budi->id);

        $response->assertOk();

        $this->assertSame(['row-budi'], $this->markers($response->getContent()));
    }

    public function test_the_entity_filter_narrows_to_one_entity(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 09:00:00');
        AuditLogger::record($budi, 'buat', 'konten', 1, null, ['marker' => 'row-konten']);

        Carbon::setTestNow('2026-10-27 10:00:00');
        AuditLogger::record($budi, 'buat', 'event', 2, null, ['marker' => 'row-event']);

        $response = $this->actingAs($owner)->get('/owner/audit?entity=konten');

        $response->assertOk();

        $this->assertSame(['row-konten'], $this->markers($response->getContent()));
    }

    public function test_the_action_filter_narrows_to_one_action(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 09:00:00');
        AuditLogger::record($budi, 'ekspor', 'event', 1, null, ['marker' => 'row-ekspor']);

        Carbon::setTestNow('2026-10-27 10:00:00');
        AuditLogger::record($budi, 'buat', 'event', 2, null, ['marker' => 'row-buat']);

        $response = $this->actingAs($owner)->get('/owner/audit?action=ekspor');

        $response->assertOk();

        $this->assertSame(['row-ekspor'], $this->markers($response->getContent()));
    }

    public function test_the_filters_offer_the_whole_closed_vocabulary(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->get('/owner/audit');

        $response->assertOk();

        $content = $response->getContent();

        $actionLabels = [
            'buat' => 'Buat',
            'ubah' => 'Ubah',
            'hapus' => 'Hapus',
            'setujui' => 'Setujui',
            'tolak' => 'Tolak',
            'revoke' => 'Revoke',
            'daftar' => 'Daftar',
            'masuk' => 'Masuk',
            'keluar' => 'Keluar',
            'impor' => 'Impor',
            'ekspor' => 'Ekspor',
            'backup' => 'Backup',
        ];

        $entityLabels = [
            'event' => 'Event',
            'vendor' => 'Vendor',
            'budget' => 'Budget',
            'konten' => 'Konten',
            'media' => 'Media',
            'akun' => 'Akun',
            'konfigurasi' => 'Konfigurasi',
            // The vendor's answer to an assignment (2026-11-09) is audited under
            // its own entity, so the filter must offer it.
            'event_vendor' => 'Penugasan vendor',
            // The Manager-curated reviews (2026-11-09) are audited under their
            // own entity, so the filter must offer it too.
            'testimonial' => 'Testimoni',
        ];

        // The filter enumerates the whole closed vocabulary: a filter that
        // hid `impor`, `ekspor` or `backup` would hide exactly the actions
        // the Web Manager's and the exports' trails are made of.
        $this->assertSame(
            array_keys($actionLabels),
            $this->optionValues($content, 'action'),
            'The action filter does not offer every action of the closed vocabulary.',
        );

        $this->assertSame(
            array_keys($entityLabels),
            $this->optionValues($content, 'entity'),
            'The entity filter does not offer every entity of the closed vocabulary.',
        );

        foreach ($actionLabels as $value => $label) {
            $this->assertSame(
                $label,
                $this->optionText($content, 'action', $value),
                "The action filter does not label `{$value}`.",
            );
        }

        foreach ($entityLabels as $value => $label) {
            $this->assertSame(
                $label,
                $this->optionText($content, 'entity', $value),
                "The entity filter does not label `{$value}`.",
            );
        }

        // The model's own lists are the authority the filter is checked
        // against: the screen must not drift from the closed vocabulary.
        $this->assertSame(AuditLog::ACTIONS, array_keys($actionLabels));
        $this->assertSame(AuditLog::ENTITIES, array_keys($entityLabels));
    }

    public function test_the_date_range_is_inclusive_of_both_days(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 23:59:00');
        AuditLogger::record($budi, 'buat', 'event', 1, null, ['marker' => 'row-in']);

        Carbon::setTestNow('2026-10-28 00:00:00');
        AuditLogger::record($budi, 'buat', 'event', 2, null, ['marker' => 'row-out']);

        $response = $this->actingAs($owner)->get('/owner/audit?from=2026-10-01&to=2026-10-27');

        $response->assertOk();

        $this->assertSame(['row-in'], $this->markers($response->getContent()));
    }

    public function test_an_invalid_filter_value_is_ignored(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 09:00:00');
        AuditLogger::record($budi, 'buat', 'event', 1, null, ['marker' => 'row-satu']);

        Carbon::setTestNow('2026-10-27 10:00:00');
        AuditLogger::record($budi, 'buat', 'event', 2, null, ['marker' => 'row-dua']);

        $response = $this->actingAs($owner)->get(
            '/owner/audit?actor=abc&entity[]=x&action=wat&from=kemarin&to=2026-02-31'
        );

        $response->assertOk();

        $this->assertSame(
            ['row-dua', 'row-satu'],
            $this->markers($response->getContent()),
            'An invalid filter value narrowed the log.',
        );
    }

    public function test_the_log_paginates_at_twenty_five_and_carries_the_filters(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 14:05:33');

        for ($row = 1; $row <= 26; $row++) {
            AuditLogger::record($budi, 'ekspor', 'event', $row, null, ['marker' => sprintf('row-%02d', $row)]);
        }

        $response = $this->actingAs($owner)->get('/owner/audit?action=ekspor');

        $response->assertOk();

        $this->assertCount(25, $this->markers($response->getContent()));

        $pageTwo = null;

        foreach ($this->hrefs($response->getContent()) as $href) {
            if (str_contains($href, 'page=2')) {
                $pageTwo = $href;
                break;
            }
        }

        $this->assertNotNull($pageTwo, 'The screen offers no link to the second page.');
        $this->assertStringContainsString('action=ekspor', $pageTwo, 'The page link lost the filter.');
    }

    public function test_the_payload_renders_as_key_value_rows(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 14:05:33');
        AuditLogger::record(
            $budi,
            'ubah',
            'budget',
            42,
            [
                'nilai' => 1000,
                'status' => null,
                'rincian' => ['a' => 1],
                'kosong' => [],
            ],
            ['nilai_akhir' => 2500],
        );

        $response = $this->actingAs($owner)->get('/owner/audit');

        $response->assertOk();

        $content = $response->getContent();

        $this->assertStringContainsString('<details', $content);
        $this->assertStringContainsString('<dl', $content);

        // The keys are the payload's own field names, verbatim; a scalar is
        // text, a null and an empty array are an em dash, and an array is
        // JSON.
        $this->assertSame('1000', $this->payloadValue($content, 'nilai'));
        $this->assertSame('—', $this->payloadValue($content, 'status'));
        $this->assertSame('{"a":1}', $this->payloadValue($content, 'rincian'));
        $this->assertSame('—', $this->payloadValue($content, 'kosong'));
        $this->assertSame('2500', $this->payloadValue($content, 'nilai_akhir'));
    }

    public function test_the_payload_masks_credentials_in_both_payloads(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 14:05:33');
        AuditLogger::record(
            $budi,
            'ubah',
            'akun',
            12,
            ['password' => 'sandi-raw', 'secret' => 'rahasia-raw'],
            ['password' => 'sandi-hash', 'secret' => 'rahasia-hash'],
        );

        $response = $this->actingAs($owner)->get('/owner/audit');

        $response->assertOk();

        $content = $response->getContent();

        // Every payload key contains the credential — the before and the
        // after column both render the em dash, and the stored value never
        // reaches the page. The key is rendered, the value is not.
        $this->assertEquals(['—', '—'], $this->payloadValues($content, 'password'));
        $this->assertEquals(['—', '—'], $this->payloadValues($content, 'secret'));

        $this->assertStringNotContainsString('sandi-raw', $content);
        $this->assertStringNotContainsString('rahasia-raw', $content);
        $this->assertStringNotContainsString('sandi-hash', $content);
        $this->assertStringNotContainsString('rahasia-hash', $content);
    }

    public function test_page_zero_renders_the_first_page(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 14:05:33');

        for ($row = 1; $row <= 3; $row++) {
            AuditLogger::record($budi, 'buat', 'event', $row, null, [
                'marker' => sprintf('row-%02d', $row),
            ]);
        }

        $response = $this->actingAs($owner)->get('/owner/audit?page=0');

        $response->assertOk();

        $this->assertSame(
            ['row-03', 'row-02', 'row-01'],
            $this->markers($response->getContent()),
        );
    }

    public function test_a_page_past_the_last_says_the_log_still_holds_rows(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 14:05:33');

        for ($row = 1; $row <= 26; $row++) {
            AuditLogger::record($budi, 'buat', 'event', $row, null, [
                'marker' => sprintf('row-%02d', $row),
            ]);
        }

        $response = $this->actingAs($owner)->get('/owner/audit?page=3');

        $response->assertOk();

        $rendered = $this->text($response->getContent());

        // The screen keeps the log's count and says a page past the last
        // exists, rather than claiming the log is empty.
        $this->assertStringContainsString('Halaman ini tidak ada.', $rendered);
    }

    public function test_an_empty_log_says_so(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->get('/owner/audit');

        $response->assertOk();

        $rendered = $this->text($response->getContent());

        $this->assertStringContainsString('Belum ada catatan audit.', $rendered);
    }

    public function test_a_filter_that_matches_nothing_says_so(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 14:05:33');
        AuditLogger::record($budi, 'buat', 'event', 1);

        $response = $this->actingAs($owner)->get('/owner/audit?action=backup');

        $response->assertOk();

        $rendered = $this->text($response->getContent());

        $this->assertStringContainsString('Tidak ada catatan pada filter ini.', $rendered);
    }

    public function test_the_screen_has_no_write_control_and_no_write_route(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 14:05:33');
        AuditLogger::record($budi, 'buat', 'event', 1);

        $response = $this->actingAs($owner)->get('/owner/audit');

        $response->assertOk();

        // The sign-out form is the one control a read-only screen keeps.
        $content = $this->withoutSignOut((string) $response->getContent());

        $this->assertStringNotContainsString('method="POST"', $content);
        $this->assertStringNotContainsString('name="_method"', $content);

        // No mutation control: the two words a write control carries are
        // absent from every link and button on the page. The action filter
        // offers `Hapus` as one of the twelve closed actions, so the words
        // are checked on the controls, not on the whole page.
        foreach ($this->controls($content) as $control) {
            $this->assertStringNotContainsString('Edit', $control);
            $this->assertStringNotContainsString('Hapus', $control);
        }

        // The write verb is refused by the router itself: there is no route.
        $this->actingAs($owner)->post('/owner/audit')->assertStatus(405);
    }

    public function test_every_role_but_the_owner_is_refused(): void
    {
        // A guest is sent to the sign-in screen, not refused. The guest is
        // checked first: `actingAs` keeps the account on the guard for the
        // rest of the test.
        $this->get('/owner/audit')->assertRedirect(route('login'));

        foreach ([Role::Manager, Role::Staff, Role::WebManager, Role::Client] as $role) {
            $account = User::factory()->create(['peran' => $role]);

            $this->actingAs($account)->get('/owner/audit')->assertForbidden();
        }
    }

    public function test_reading_the_log_writes_nothing(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $budi = $this->account('Budi', Role::Manager);

        Carbon::setTestNow('2026-10-27 14:05:33');
        AuditLogger::record($budi, 'buat', 'event', 1);

        $before = AuditLog::query()->count();

        $queries = [
            '',
            '?actor='.$budi->id,
            '?entity=event',
            '?action=buat',
            '?from=2026-01-01&to=2026-12-31',
            '?page=2',
            '?actor=999999',
            '?action=tidak-ada',
        ];

        foreach ($queries as $query) {
            $this->actingAs($owner)->get('/owner/audit'.$query)->assertOk();
        }

        $this->assertSame($before, AuditLog::query()->count(), 'Reading the log wrote a row.');
    }

    public function test_the_owner_report_screen_links_to_the_audit_log(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->get('/owner/reports');

        $response->assertOk();

        $this->assertStringContainsString(route('owner.audit.index'), $response->getContent());
    }

    /**
     * An account with a pinned id.
     *
     * The screen renders the actor as `#12 — Budi`, so the test needs an
     * actor whose id is known rather than whatever the database hands out.
     */
    private function account(string $nama, Role $role, ?int $id = null): User
    {
        $user = User::factory()->make(['nama' => $nama, 'peran' => $role]);

        if ($id !== null) {
            $user->forceFill(['id' => $id]);
        }

        $user->save();

        return $user;
    }

    /**
     * Remove an account while the audit row that names it stays.
     *
     * The table's foreign key refuses the delete, but the screen must
     * survive an account that is gone: the log describes the act even when
     * the account is no longer there.
     */
    private function forget(User $user): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            DB::table('users')->where('id', $user->getKey())->delete();
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    /**
     * The row markers of the rendered payload, in document order.
     *
     * @return list<string>
     */
    private function markers(string $html): array
    {
        preg_match_all('/row-[a-z0-9]+/', $html, $matches);

        return $matches[0];
    }

    /**
     * Every href on the screen.
     *
     * @return list<string>
     */
    private function hrefs(string $html): array
    {
        preg_match_all('/href="([^"]+)"/', $html, $matches);

        return $matches[1];
    }

    /**
     * Every link and button on the screen, with their text.
     *
     * @return list<string>
     */
    private function controls(string $html): array
    {
        preg_match_all('/<(a|button)\b[^>]*>(.*?)<\/\1>/s', $html, $matches);

        return array_map(
            static fn (string $text): string => trim((string) preg_replace('/\s+/', ' ', strip_tags($text))),
            $matches[2] ?? [],
        );
    }

    /**
     * The values of a select's options, the empty one excluded.
     *
     * @return list<string>
     */
    private function optionValues(string $html, string $name): array
    {
        preg_match('/<select[^>]*name="'.$name.'".*?<\/select>/s', $html, $select);
        preg_match_all('/<option[^>]*value="([^"]*)"/', $select[0] ?? '', $matches);

        return array_values(array_filter($matches[1], static fn (string $value): bool => $value !== ''));
    }

    /**
     * The text of one option of a select.
     */
    private function optionText(string $html, string $name, string $value): string
    {
        preg_match('/<select[^>]*name="'.$name.'".*?<\/select>/s', $html, $select);
        preg_match_all('/<option[^>]*value="([^"]*)"[^>]*>(.*?)<\/option>/s', $select[0] ?? '', $matches, PREG_SET_ORDER);

        foreach ($matches as $option) {
            if (($option[1] ?? '') === $value) {
                return trim(strip_tags($option[2] ?? ''));
            }
        }

        return '';
    }

    /**
     * The rendered value of one key of a payload.
     */
    private function payloadValue(string $html, string $key): string
    {
        preg_match(
            '/<dt[^>]*>'.preg_quote($key, '/').'<\/dt>\s*<dd[^>]*>(.*?)<\/dd>/s',
            $html,
            $matches,
        );

        return trim(html_entity_decode(strip_tags($matches[1] ?? ''), ENT_QUOTES));
    }

    /**
     * The rendered values of every row of one payload key.
     *
     * The table shows two payloads — before and after — and the test needs
     * both. The documents order is the order of the keywords, the before
     * value first.
     *
     * @return list<string>
     */
    private function payloadValues(string $html, string $key): array
    {
        preg_match_all(
            '/<dt[^>]*>'.preg_quote($key, '/').'<\/dt>\s*<dd[^>]*>(.*?)<\/dd>/s',
            $html,
            $matches,
            PREG_SET_ORDER,
        );

        return array_map(
            static fn (array $match): string => trim(html_entity_decode(strip_tags($match[1] ?? ''), ENT_QUOTES)),
            $matches,
        );
    }

    /**
     * The screen's text, with its whitespace collapsed.
     */
    private function text(string $html): string
    {
        return trim((string) preg_replace('/\s+/', ' ', strip_tags($html)));
    }
}
