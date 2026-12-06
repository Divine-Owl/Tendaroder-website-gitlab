<?php

namespace Tests\Feature\WebManager;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\RedirectMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * The 301 redirect map (concept/12-seo-content.md:119-168).
 *
 * The map is the old site's traffic carried over: every old path that has
 * traffic answers a permanent redirect to the nearest new page. It lives in
 * `site_settings` under `seo.redirects` (ruling R10) and the file is its
 * import/export format.
 *
 * Both sides of an entry are site-relative paths (ruling R11): a target is
 * never a route name, because a route rename must not break the map.
 */
class RedirectMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The map is cached in one key, and the array cache store outlives a
        // single test: a map written by one test must not answer the next.
        Cache::flush();
    }

    public function test_an_old_path_redirects_with_a_permanent_redirect(): void
    {
        RedirectMap::put('/sewa-tenda-jakarta', '/areas/jakarta');

        $response = $this->get('/sewa-tenda-jakarta');

        $response->assertStatus(301);
        $response->assertHeader('Location', url('/areas/jakarta'));
    }

    public function test_an_unknown_path_is_not_redirected(): void
    {
        $this->get('/tidak-ada')->assertNotFound();
    }

    public function test_the_root_and_the_reserved_prefixes_are_never_redirected(): void
    {
        // The map holds the entry even though the form refuses one: the
        // middleware's own guard is what answers here.
        RedirectMap::put('/admin', '/');
        RedirectMap::put('/storage', '/');

        foreach (['/', '/admin', '/storage/x', '/build/app.css'] as $path) {
            $response = $this->get($path);

            $this->assertNotSame(
                301,
                $response->getStatusCode(),
                "The path [{$path}] was redirected.",
            );
        }
    }

    public function test_the_query_string_does_not_change_the_match(): void
    {
        RedirectMap::put('/lama', '/baru');

        $response = $this->get('/lama?utm=1');

        $response->assertStatus(301);
        $response->assertHeader('Location', url('/baru'));
    }

    public function test_a_trailing_slash_is_normalised(): void
    {
        RedirectMap::put('/lama', '/baru');

        $this->get('/lama/')
            ->assertStatus(301)
            ->assertHeader('Location', url('/baru'));
    }

    public function test_a_mapped_path_reaches_its_target_in_one_hop(): void
    {
        // The target is itself a source: the visitor must arrive in one hop,
        // not two.
        RedirectMap::put('/a', '/b');
        RedirectMap::put('/b', '/c');

        $response = $this->get('/a');

        $response->assertStatus(301);
        $response->assertHeader('Location', url('/c'));
    }

    public function test_adding_a_redirect_writes_one_ubah_row(): void
    {
        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->post(route('admin.seo.redirects.store'), [
            'dari' => '/sewa-tenda-jakarta',
            'ke' => '/areas/jakarta',
        ]);

        $response->assertRedirect(route('admin.seo.redirects.index'));
        $response->assertSessionHas('web_manager_notice', 'redirect_tersimpan');

        $this->assertDatabaseCount('audit_logs', 1);

        $log = AuditLog::query()->firstOrFail();

        $this->assertSame('ubah', $log->action, 'The addition was not audited as a change.');
        $this->assertSame('konfigurasi', $log->entity, 'The addition was audited on the wrong entity.');
        $this->assertNull($log->entity_id, 'The configuration audit row points at a row of its own.');

        $after = $log->after_value ?? [];

        $this->assertSame('/sewa-tenda-jakarta', $after['dari'] ?? null, 'The audit row does not carry the source.');
        $this->assertSame('/areas/jakarta', $after['ke'] ?? null, 'The audit row does not carry the target.');

        // The map itself is not copied into the log.
        $this->assertArrayNotHasKey('peta', $after, 'The audit row carries the whole map.');

        // The map is stored, and the cache is flushed: the next request
        // answers with the redirect without a second write.
        $this->assertSame(
            ['/sewa-tenda-jakarta' => '/areas/jakarta'],
            SiteSetting::get('seo.redirects'),
            'The map was not stored.',
        );

        $this->get('/sewa-tenda-jakarta')->assertStatus(301);

        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_editing_and_deleting_a_redirect_are_audited(): void
    {
        $webManager = $this->webManager();

        $this->actingAs($webManager)->post(route('admin.seo.redirects.store'), [
            'dari' => '/lama',
            'ke' => '/baru',
        ])->assertSessionHasNoErrors();

        $this->actingAs($webManager)->post(route('admin.seo.redirects.update'), [
            'dari_lama' => '/lama',
            'dari' => '/lama-sekarang',
            'ke' => '/baru-sekarang',
        ])->assertSessionHasNoErrors();

        $this->actingAs($webManager)->post(route('admin.seo.redirects.destroy'), [
            'dari' => '/lama-sekarang',
        ])->assertSessionHasNoErrors();

        // Three rows: the addition, the edit and the delete.
        $this->assertDatabaseCount('audit_logs', 3);

        $logs = AuditLog::query()->orderBy('id')->get();

        $this->assertSame('ubah', $logs[1]->action, 'The edit was not audited as a change.');
        $this->assertSame('konfigurasi', $logs[1]->entity, 'The edit was audited on the wrong entity.');
        $this->assertSame('ubah', $logs[2]->action, 'The delete was not audited as a change.');
        $this->assertSame('konfigurasi', $logs[2]->entity, 'The delete was audited on the wrong entity.');

        // The map holds nothing any more.
        $this->assertSame([], SiteSetting::get('seo.redirects'), 'The map still holds the deleted entry.');

        $this->get('/lama-sekarang')->assertNotFound();
    }

    public function test_a_redirect_must_be_site_relative(): void
    {
        $webManager = $this->webManager();

        $this->actingAs($webManager)->post(route('admin.seo.redirects.store'), [
            'dari' => 'https://contoh.co.id/lama',
            'ke' => '/baru',
        ])->assertSessionHasErrors('dari');

        $this->actingAs($webManager)->post(route('admin.seo.redirects.store'), [
            'dari' => '/lama',
            'ke' => 'https://contoh.co.id/baru',
        ])->assertSessionHasErrors('ke');

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame([], SiteSetting::get('seo.redirects'), 'A refused redirect was stored.');
    }

    public function test_a_redirect_to_itself_is_refused(): void
    {
        $this->actingAs($this->webManager())->post(route('admin.seo.redirects.store'), [
            'dari' => '/lama',
            'ke' => '/lama',
        ])->assertSessionHasErrors('ke');

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_reserved_prefix_cannot_be_redirected(): void
    {
        $this->actingAs($this->webManager())->post(route('admin.seo.redirects.store'), [
            'dari' => '/admin',
            'ke' => '/baru',
        ])->assertSessionHasErrors('dari');

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_duplicate_source_is_refused(): void
    {
        $webManager = $this->webManager();

        $this->actingAs($webManager)->post(route('admin.seo.redirects.store'), [
            'dari' => '/lama',
            'ke' => '/baru',
        ])->assertSessionHasNoErrors();

        $this->actingAs($webManager)->post(route('admin.seo.redirects.store'), [
            'dari' => '/lama',
            'ke' => '/lain',
        ])->assertSessionHasErrors('dari');

        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertSame(
            '/baru',
            SiteSetting::get('seo.redirects')['/lama'] ?? null,
            'The duplicate source overwrote the entry.',
        );
    }

    public function test_the_map_paginates_at_twenty_five_and_filters(): void
    {
        $webManager = $this->webManager();

        for ($index = 1; $index <= 26; $index++) {
            $suffix = str_pad((string) $index, 2, '0', STR_PAD_LEFT);

            RedirectMap::put('/p-'.$suffix, '/q-'.$suffix);
        }

        $first = $this->actingAs($webManager)->get(route('admin.seo.redirects.index'));

        $first->assertOk();

        $html = $first->getContent();

        $this->assertStringContainsString('/p-01', $html, 'The first entry is missing from the first page.');
        $this->assertStringContainsString('/p-25', $html, 'The twenty-fifth entry is missing from the first page.');
        $this->assertStringNotContainsString('/p-26', $html, 'The first page shows more than twenty-five entries.');

        // The second page holds the rest.
        $second = $this->actingAs($webManager)->get(route('admin.seo.redirects.index', ['page' => 2]));

        $this->assertStringContainsString('/p-26', $second->getContent(), 'The last entry is missing from the second page.');

        // The search narrows the list.
        $filtered = $this->actingAs($webManager)->get(route('admin.seo.redirects.index', ['cari' => '26']));

        $filtered->assertOk();

        $html = $filtered->getContent();

        $this->assertStringContainsString('/p-26', $html, 'The search did not find the entry.');
        $this->assertStringNotContainsString('/p-01', $html, 'The search did not narrow the list.');
    }

    public function test_an_import_writes_one_impor_row_and_merges(): void
    {
        RedirectMap::put('/lama-0', '/baru-0');

        $response = $this->actingAs($this->webManager())->post(route('admin.seo.redirects.import'), [
            'berkas' => UploadedFile::fake()->createWithContent(
                'peta.csv',
                "dari,ke\n/lama-1,/baru-1\n/lama-2,/baru-2\n",
            ),
        ]);

        $response->assertRedirect(route('admin.seo.index'));
        $response->assertSessionHas('web_manager_notice', 'redirect_diimpor');

        $this->assertDatabaseCount('audit_logs', 1);

        $log = AuditLog::query()->firstOrFail();

        $this->assertSame('impor', $log->action, 'The import was not audited as an import.');
        $this->assertSame('konfigurasi', $log->entity, 'The import was audited on the wrong entity.');
        $this->assertNull($log->before_value, 'The import row carries a before state.');

        $after = $log->after_value ?? [];

        $this->assertSame(2, $after['jumlah_berkas'] ?? null, 'The audit row does not count the file.');
        $this->assertSame(3, $after['jumlah_peta'] ?? null, 'The audit row does not count the map.');
        $this->assertSame(0, $after['ditimpa'] ?? null, 'The audit row counts an overwrite that did not happen.');

        // The file is merged into the map, and the old entry stays.
        $map = SiteSetting::get('seo.redirects');

        $this->assertSame('/baru-0', $map['/lama-0'] ?? null, 'The import dropped the existing entry.');
        $this->assertSame('/baru-1', $map['/lama-1'] ?? null, 'The first imported entry is missing.');
        $this->assertSame('/baru-2', $map['/lama-2'] ?? null, 'The second imported entry is missing.');
    }

    public function test_an_import_is_all_or_nothing(): void
    {
        $response = $this->actingAs($this->webManager())->post(route('admin.seo.redirects.import'), [
            'berkas' => UploadedFile::fake()->createWithContent(
                'peta.csv',
                "dari,ke\n/lama-1,/baru-1\nlama-2,/baru-2\n",
            ),
        ]);

        $response->assertSessionHasErrors('berkas');

        $this->assertSame([], SiteSetting::get('seo.redirects'), 'A refused import was stored.');
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_an_import_names_the_bad_row(): void
    {
        $response = $this->actingAs($this->webManager())->post(route('admin.seo.redirects.import'), [
            'berkas' => UploadedFile::fake()->createWithContent(
                'peta.csv',
                "dari,ke\n/lama-1,/baru-1\n/lama-2,/baru-2\n/lama-3,https://contoh.co.id\n",
            ),
        ]);

        $response->assertSessionHasErrors('berkas');

        $message = (string) session('errors')->first('berkas');

        $this->assertStringContainsString('3', $message, 'The failure does not name the row.');
    }

    public function test_a_malformed_json_file_is_refused(): void
    {
        $response = $this->actingAs($this->webManager())->post(route('admin.seo.redirects.import'), [
            'berkas' => UploadedFile::fake()->createWithContent('peta.json', '{bukan json'),
        ]);

        $response->assertSessionHasErrors('berkas');
        $response->assertSessionHas('web_manager_notice', 'impor_gagal');

        $this->assertSame([], SiteSetting::get('seo.redirects'), 'A refused import was stored.');
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_an_export_writes_one_ekspor_row_and_returns_csv(): void
    {
        RedirectMap::put('/lama', '/baru');

        $response = $this->actingAs($this->webManager())->get(route('admin.seo.redirects.export'));

        $response->assertOk();

        $this->assertStringContainsString(
            'text/csv',
            (string) $response->headers->get('Content-Type'),
            'The export is not a CSV.',
        );

        $content = (string) $response->getContent();

        $this->assertStringContainsString('dari', $content, 'The export has no source column.');
        $this->assertStringContainsString('ke', $content, 'The export has no target column.');
        $this->assertStringContainsString('/lama', $content, 'The export does not carry the source.');
        $this->assertStringContainsString('/baru', $content, 'The export does not carry the target.');

        $this->assertDatabaseCount('audit_logs', 1);

        $log = AuditLog::query()->firstOrFail();

        $this->assertSame('ekspor', $log->action, 'The export was not audited as an export.');
        $this->assertSame('konfigurasi', $log->entity, 'The export was audited on the wrong entity.');
        $this->assertSame(1, $log->after_value['jumlah'] ?? null, 'The audit row does not count the map.');
    }

    /**
     * The Web Manager — the one role the platform screens belong to.
     */
    private function webManager(): User
    {
        return User::factory()->create(['peran' => Role::WebManager]);
    }
}
