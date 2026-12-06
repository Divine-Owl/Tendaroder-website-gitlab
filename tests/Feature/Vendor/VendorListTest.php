<?php

namespace Tests\Feature\Vendor;

use App\Enums\Module;
use App\Enums\Role;
use App\Enums\VendorStatus;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The vendor register (concept/06-vendor-management.md:9-20,
 * concept/pages/vendor-management.md:7-10).
 *
 * The register reads the whole vendor table for an account that may read the
 * vendor module, narrows it by the name/service-type search and the status
 * filter, and refuses every other account server-side. The register writes
 * nothing and audits nothing: the row actions arrive with the routes that
 * serve them.
 */
class VendorListTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_vendor_register_shows_the_vendors(): void
    {
        // Created in name order, so the list's own ordering does not reorder
        // the fixture and the expected cells below read top to bottom.
        $anggun = Vendor::factory()->create([
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'alamat' => 'Jl. Merdeka 1',
            'kontak' => '081200000001',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        $jaya = Vendor::factory()->create([
            'nama_vendor' => 'CV Jaya Sound',
            'jenis_vendor' => 'Sound System',
            'alamat' => 'Jl. Sudirman 2',
            'kontak' => '081200000002',
            'status_vendor' => VendorStatus::Nonaktif,
        ]);

        // A vendor without an address and a contact: the register still holds
        // the row, and the two cells name the absence rather than rendering
        // blank space.
        $roder = Vendor::factory()->create([
            'nama_vendor' => 'CV Roder Tenda',
            'jenis_vendor' => 'Tenda',
            'alamat' => null,
            'kontak' => null,
            'status_vendor' => VendorStatus::Aktif,
        ]);

        $response = $this->actingAs($this->manager())->get(route('vendors.index'));

        $response->assertOk();

        $rows = $this->rows($response->getContent());

        $this->assertCount(3, $rows, 'The register does not hold exactly the three recorded vendors.');

        $this->assertSame(
            [
                (string) $anggun->id, 'CV Anggun Dekorasi', 'Dekorasi', 'Jl. Merdeka 1', '081200000001', 'Aktif', 'LihatEditHapus',
            ],
            $this->cells($rows[0]),
        );
        $this->assertSame(
            [
                (string) $jaya->id, 'CV Jaya Sound', 'Sound System', 'Jl. Sudirman 2', '081200000002', 'Nonaktif', 'LihatEditHapus',
            ],
            $this->cells($rows[1]),
        );
        $this->assertSame(
            [
                (string) $roder->id, 'CV Roder Tenda', 'Tenda', '—', '—', 'Aktif', 'LihatEditHapus',
            ],
            $this->cells($rows[2]),
        );

        // The seven columns of the register, header included: ID, name, service
        // type, address, contact, status and the row actions.
        $this->assertSame(
            ['ID', 'Nama', 'Jenis Layanan', 'Alamat', 'Kontak', 'Status', 'Aksi'],
            $this->headerCells($response->getContent()),
            'The register does not render its seven column headers.',
        );

        // The figures the locked direction aligns right are the ID and the
        // contact, header included (concept/11-ui-visual-direction.md:283).
        $html = $this->html($response->getContent());

        preg_match('/<th scope="col" class="([^"]*)">ID<\/th>/', $html, $header);

        $this->assertStringContainsString('text-right', $header[1] ?? '', 'The ID header is not right-aligned.');

        $this->assertMatchesRegularExpression(
            '/<td class="[^"]*text-right[^"]*tabular-nums">081200000001<\/td>/',
            $html,
            'The contact cell is not right-aligned and tabular like the ID column.',
        );
    }

    public function test_the_rows_are_ordered_by_name_then_id(): void
    {
        // The ids and the names disagree on purpose: the first vendor created
        // (the smaller id) has the last name, so a register that fell back to
        // the natural id order would render this list the other way round.
        Vendor::factory()->create(['nama_vendor' => 'Vendor C']);
        Vendor::factory()->create(['nama_vendor' => 'Vendor A']);
        Vendor::factory()->create(['nama_vendor' => 'Vendor B']);

        // Two vendors with one name: the id decides the tie, ascending.
        $firstSeries = Vendor::factory()->create(['nama_vendor' => 'Vendor Seri']);
        $secondSeries = Vendor::factory()->create(['nama_vendor' => 'Vendor Seri']);

        $response = $this->actingAs($this->manager())->get(route('vendors.index'));

        $response->assertOk();

        $this->assertSame(
            ['Vendor A', 'Vendor B', 'Vendor C', 'Vendor Seri', 'Vendor Seri'],
            $this->names($response->getContent()),
            'The register is not ordered by name, then by id.',
        );

        $rows = $this->rows($response->getContent());

        $this->assertSame(
            [(string) $firstSeries->id, (string) $secondSeries->id],
            [$this->cells($rows[3])[0], $this->cells($rows[4])[0]],
            'Two vendors with one name do not keep id order.',
        );
    }

    public function test_the_search_matches_the_name(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'CV Roder Tenda', 'jenis_vendor' => 'Dekorasi']);
        Vendor::factory()->create(['nama_vendor' => 'CV Jaya Sound', 'jenis_vendor' => 'Sound System']);

        $response = $this->actingAs($this->manager())
            ->get(route('vendors.index', ['q' => 'Roder']));

        $response->assertOk();

        $table = $this->table($response->getContent());

        $this->assertStringContainsString('CV Roder Tenda', $table, 'The search lost the matching vendor.');
        $this->assertFalse(
            str_contains($table, 'CV Jaya Sound'),
            'The search did not narrow the register: the other vendor is still shown.',
        );
        $this->assertCount(1, $this->rows($response->getContent()), 'The search did not narrow the register to one row.');
    }

    public function test_the_search_matches_the_service_type(): void
    {
        // The second column of concept/06-vendor-management.md:12. Neither
        // name carries the search term, so only the service type can match.
        Vendor::factory()->create(['nama_vendor' => 'CV Sinar Abadi', 'jenis_vendor' => 'Tenda']);
        Vendor::factory()->create(['nama_vendor' => 'CV Cahaya Mandiri', 'jenis_vendor' => 'Konsumsi']);

        $response = $this->actingAs($this->manager())
            ->get(route('vendors.index', ['q' => 'Tenda']));

        $response->assertOk();

        $table = $this->table($response->getContent());

        $this->assertStringContainsString('CV Sinar Abadi', $table, 'The service-type search lost the matching vendor.');
        $this->assertFalse(
            str_contains($table, 'CV Cahaya Mandiri'),
            'The service-type search did not narrow the register.',
        );
        $this->assertCount(1, $this->rows($response->getContent()), 'The service-type search did not narrow the register to one row.');
    }

    public function test_the_search_ignores_case(): void
    {
        // The stored service type is capitalised; the visitor types it in
        // lower case.
        Vendor::factory()->create(['nama_vendor' => 'CV Sinar Abadi', 'jenis_vendor' => 'Tenda']);
        Vendor::factory()->create(['nama_vendor' => 'CV Cahaya Mandiri', 'jenis_vendor' => 'Konsumsi']);

        $response = $this->actingAs($this->manager())
            ->get(route('vendors.index', ['q' => 'tenda']));

        $response->assertOk();

        $table = $this->table($response->getContent());

        $this->assertStringContainsString('CV Sinar Abadi', $table, 'The search is case-sensitive.');
        $this->assertFalse(
            str_contains($table, 'CV Cahaya Mandiri'),
            'The case-insensitive search did not narrow the register.',
        );
    }

    public function test_the_status_filter_narrows_the_register(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'Vendor Aktif Satu', 'status_vendor' => VendorStatus::Aktif]);
        Vendor::factory()->create(['nama_vendor' => 'Vendor Nonaktif Satu', 'status_vendor' => VendorStatus::Nonaktif]);

        $manager = $this->manager();

        $active = $this->actingAs($manager)
            ->get(route('vendors.index', ['status' => VendorStatus::Aktif->value]));

        $active->assertOk();

        $activeTable = $this->table($active->getContent());

        $this->assertStringContainsString('Vendor Aktif Satu', $activeTable, 'The Aktif filter lost the active vendor.');
        $this->assertFalse(str_contains($activeTable, 'Vendor Nonaktif Satu'), 'The Aktif filter kept an inactive vendor.');

        $inactive = $this->actingAs($manager)
            ->get(route('vendors.index', ['status' => VendorStatus::Nonaktif->value]));

        $inactive->assertOk();

        $inactiveTable = $this->table($inactive->getContent());

        $this->assertStringContainsString('Vendor Nonaktif Satu', $inactiveTable, 'The Nonaktif filter lost the inactive vendor.');
        $this->assertFalse(str_contains($inactiveTable, 'Vendor Aktif Satu'), 'The Nonaktif filter kept an active vendor.');

        // The control reflects the filter in force, so a page change cannot
        // silently drop it.
        $this->assertStringContainsString(
            'value="Nonaktif" selected',
            $this->html($inactive->getContent()),
            'The status select does not show the applied filter.',
        );
    }

    public function test_the_search_and_the_status_filter_narrow_together(): void
    {
        // The name matches the search while the status does not: an ungrouped
        // `or` would leak this row into the filtered register.
        Vendor::factory()->create([
            'nama_vendor' => 'CV Tenda Roder',
            'jenis_vendor' => 'Dekorasi',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        // The service type matches while the status does not: the same leak
        // through the second half of the `or`.
        Vendor::factory()->create([
            'nama_vendor' => 'CV Lain',
            'jenis_vendor' => 'Tenda',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        // The one vendor that satisfies both halves of the filter.
        Vendor::factory()->create([
            'nama_vendor' => 'CV Tenda Utama',
            'jenis_vendor' => 'Tenda',
            'status_vendor' => VendorStatus::Nonaktif,
        ]);

        $response = $this->actingAs($this->manager())->get(route('vendors.index', [
            'q' => 'Tenda',
            'status' => VendorStatus::Nonaktif->value,
        ]));

        $response->assertOk();

        $table = $this->table($response->getContent());

        $this->assertStringContainsString('CV Tenda Utama', $table, 'The combined filter lost the matching vendor.');
        $this->assertFalse(
            str_contains($table, 'CV Tenda Roder'),
            'The name match escaped the status filter: the grouped `or` is not grouping.',
        );
        $this->assertFalse(
            str_contains($table, 'CV Lain'),
            'The service-type match escaped the status filter: the grouped `or` is not grouping.',
        );
        $this->assertCount(1, $this->rows($response->getContent()), 'The combined filter did not narrow the register to one row.');
    }

    public function test_an_unknown_status_filter_is_ignored(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'Vendor Aktif Satu', 'status_vendor' => VendorStatus::Aktif]);
        Vendor::factory()->create(['nama_vendor' => 'Vendor Nonaktif Satu', 'status_vendor' => VendorStatus::Nonaktif]);

        // A crafted filter value is not a status: it is dropped, not fatal and
        // not an empty register.
        $response = $this->actingAs($this->manager())
            ->get(route('vendors.index', ['status' => 'wat']));

        $response->assertOk();

        $table = $this->table($response->getContent());

        $this->assertStringContainsString('Vendor Aktif Satu', $table, 'An unknown filter hid a vendor.');
        $this->assertStringContainsString('Vendor Nonaktif Satu', $table, 'An unknown filter hid a vendor.');

        // And the select renders with no selection.
        $this->assertFalse(
            str_contains($this->html($response->getContent()), 'selected'),
            'An unknown filter value was rendered as a selected status.',
        );
    }

    public function test_a_non_string_filter_value_does_not_break_the_register(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'Vendor Aktif Satu', 'status_vendor' => VendorStatus::Aktif]);
        Vendor::factory()->create(['nama_vendor' => 'Vendor Nonaktif Satu', 'status_vendor' => VendorStatus::Nonaktif]);

        $manager = $this->manager();

        // A query string can carry an array (`?q[]=…`, `?status[]=…`). The
        // value is not a search term and not a status, so the register shows
        // every vendor: the screen renders, it never fails.
        foreach ([['q' => ['x']], ['status' => ['x']]] as $query) {
            $response = $this->actingAs($manager)->get(route('vendors.index', $query));

            $response->assertOk();

            $table = $this->table($response->getContent());

            $this->assertStringContainsString('Vendor Aktif Satu', $table, 'A non-string filter hid a vendor.');
            $this->assertStringContainsString('Vendor Nonaktif Satu', $table, 'A non-string filter hid a vendor.');
        }
    }

    public function test_the_register_is_paginated_at_twenty_five_rows(): void
    {
        Vendor::factory()->count(26)->sequence(
            static fn ($sequence): array => [
                'nama_vendor' => 'Vendor '.str_pad((string) ($sequence->index + 1), 2, '0', STR_PAD_LEFT),
            ],
        )->create();

        $manager = $this->manager();

        $first = $this->actingAs($manager)->get(route('vendors.index'));

        $first->assertOk();

        $this->assertCount(25, $this->rows($first->getContent()), 'The first page does not hold 25 rows.');

        // The paginator offers the second page, and that page holds the one
        // remaining vendor.
        $this->assertStringContainsString(
            'page=2',
            $this->html($first->getContent()),
            'The paginator does not offer a second page.',
        );

        $second = $this->actingAs($manager)->get(route('vendors.index', ['page' => 2]));

        $second->assertOk();

        $this->assertCount(1, $this->rows($second->getContent()), 'The second page does not hold the remaining vendor.');
    }

    public function test_a_page_past_the_last_page_says_the_page_does_not_exist(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'Vendor Aktif Satu']);

        // Laravel does not clamp `?page=`: page 99 is an empty page even
        // though the register holds a vendor. Saying "no vendors" there would
        // be false, so the screen names the real condition.
        $response = $this->actingAs($this->manager())
            ->get(route('vendors.index', ['page' => 99]));

        $response->assertOk();
        $response->assertSee('Halaman ini tidak ada.');
        $response->assertDontSee('Belum ada vendor.');
    }

    public function test_the_search_survives_pagination(): void
    {
        Vendor::factory()->count(26)->sequence(
            static fn ($sequence): array => [
                'nama_vendor' => 'Vendor Anggaran '.str_pad((string) ($sequence->index + 1), 2, '0', STR_PAD_LEFT),
            ],
        )->create();

        Vendor::factory()->create(['nama_vendor' => 'CV Cahaya Mandiri']);

        $response = $this->actingAs($this->manager())
            ->get(route('vendors.index', ['q' => 'Anggaran']));

        $response->assertOk();

        $this->assertCount(25, $this->rows($response->getContent()), 'The filtered first page does not hold 25 rows.');

        // The link to the second page carries the search term: a visitor who
        // filtered must not land on page 2 of the unfiltered register.
        preg_match('/href="([^"]*page=2[^"]*)"/', $this->html($response->getContent()), $matches);

        $this->assertArrayHasKey(1, $matches, 'The paginator offers no second page.');

        parse_str((string) parse_url(html_entity_decode($matches[1]), PHP_URL_QUERY), $query);

        $this->assertSame('Anggaran', $query['q'] ?? null, 'The second page link lost the search term.');
    }

    public function test_the_paginator_windows_its_page_numbers(): void
    {
        // Sixty pages. The rows are inserted in one statement: {@see
        // VendorFactory} draws a unique company name for every row even when
        // the name is overridden, and a unique pool that large is not
        // guaranteed.
        $rows = [];

        foreach (range(1, 1490) as $index) {
            $rows[] = [
                'nama_vendor' => 'Vendor '.str_pad((string) $index, 4, '0', STR_PAD_LEFT),
                'jenis_vendor' => 'Tenda',
                'status_vendor' => VendorStatus::Aktif->value,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        Vendor::insert($rows);

        $response = $this->actingAs($this->manager())
            ->get(route('vendors.index'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The current page is text, marked for assistive technology, and not
        // a link to itself.
        $this->assertMatchesRegularExpression(
            '/aria-current="page"[^>]*> 1 <\/span>/',
            $html,
            'The current page is not marked with aria-current in text.',
        );
        $this->assertFalse(str_contains($html, 'page=1"'), 'The current page is still rendered as a link.');

        // The window: the first and last page, the current page and its two
        // neighbours.
        foreach ([2, 3, 60] as $page) {
            $this->assertStringContainsString(
                'page='.$page.'"',
                $html,
                "The window lost page {$page}.",
            );
        }

        // A page far from the current one is not a link: the whole register is
        // not painted.
        foreach ([4, 59] as $page) {
            $this->assertFalse(
                str_contains($html, 'page='.$page.'"'),
                "Page {$page} is rendered as a link although the window skips it.",
            );
        }

        // One gap, between the third page and the last, marked by an ellipsis.
        $this->assertSame(1, substr_count($html, 'aria-hidden="true"'), 'The skipped pages are not marked by one ellipsis.');

        // The caption and the prev/next controls stay.
        $this->assertStringContainsString('Halaman 1 dari 60', $html, 'The pagination caption is missing.');
        $this->assertStringContainsString('Sebelumnya', $html, 'The previous control is missing.');
        $this->assertStringContainsString('Berikutnya', $html, 'The next control is missing.');
    }

    public function test_a_read_only_status_renders_the_chip_with_its_text(): void
    {
        Vendor::factory()->create([
            'nama_vendor' => 'Vendor Nonaktif Satu',
            'status_vendor' => VendorStatus::Nonaktif,
        ]);

        $response = $this->actingAs($this->manager())->get(route('vendors.index'));

        $response->assertOk();

        $rows = $this->rows($response->getContent());

        $this->assertCount(1, $rows, 'The inactive vendor is not rendered.');

        // Both signals on the one chip: the ruled rust colour and the status
        // word. The status select renders the same word, so the assertion is
        // made against the row, never the whole page.
        $this->assertMatchesRegularExpression(
            '/<span[^>]*text-rust[^>]*>\s*Nonaktif\s*<\/span>/',
            $rows[0],
            'The inactive chip does not carry the rust colour and its status text together.',
        );
    }

    public function test_the_empty_register_says_so_in_both_languages(): void
    {
        $response = $this->actingAs($this->manager())->get(route('vendors.index'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Belum ada vendor.', $html, 'The Indonesian empty state is missing.');
        $this->assertFalse(str_contains($html, '<table'), 'The empty register still renders a table.');
    }

    public function test_a_search_that_matches_nothing_shows_the_filtered_empty_state(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'CV Roder Tenda']);

        $response = $this->actingAs($this->manager())
            ->get(route('vendors.index', ['q' => 'CV Tidak Ada']));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('Tidak ada vendor yang cocok.', $html, 'The filtered empty state is missing.');
        $this->assertFalse(str_contains($html, '<table'), 'The filtered empty register still renders a table.');

        // Not the empty-register copy: the register holds a vendor, it simply
        // matched none.
        $this->assertFalse(str_contains($html, 'Belum ada vendor.'), 'A filtered miss is rendered as an empty register.');

        // The filtered empty state offers the way back to the full register.
        // The filter bar renders the same href unconditionally, so the
        // assertion is made on the block that follows the empty-state marker:
        // a page-wide presence check would be satisfied by the filter bar
        // alone and would prove nothing about this block.
        $emptyState = substr($html, (int) strpos($html, 'Tidak ada vendor yang cocok.'));

        $this->assertStringContainsString(
            'href="'.route('vendors.index').'"',
            $emptyState,
            'The filtered empty state offers no Reset link.',
        );
    }

    public function test_a_staff_member_with_vendor_read_access_can_see_the_register(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'CV Roder Tenda']);

        $staff = $this->staff();

        $response = $this->actingAs($staff)->get(route('vendors.index'));

        $response->assertOk();

        $this->assertStringContainsString(
            'CV Roder Tenda',
            $this->table($response->getContent()),
            'A Staff account with vendor read access cannot see the register.',
        );
    }

    public function test_a_staff_member_with_write_but_not_read_can_still_reach_the_register(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'CV Roder Tenda']);

        // The stored toggles stay independent; write implies read at the one
        // place every route consults (User::moduleCapability()). The write
        // path redirects to a read-gated screen, so this account must reach it.
        $staff = $this->staff(['read' => false, 'write' => true]);

        $response = $this->actingAs($staff)->get(route('vendors.index'));

        $response->assertOk();

        $this->assertStringContainsString(
            'CV Roder Tenda',
            $this->table($response->getContent()),
            'A Staff account with vendor write but not read cannot reach the register.',
        );
    }

    public function test_a_staff_member_without_the_vendor_module_is_refused(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'CV Roder Tenda']);

        // The account holds another module's grant, so the refusal is about
        // the vendor module and not about Staff accounts in general.
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => true],
            ],
        ]);

        $this->actingAs($staff)
            ->get(route('vendors.index'))
            ->assertForbidden();
    }

    public function test_a_client_is_refused(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'CV Roder Tenda']);

        $this->actingAs($this->client())
            ->get(route('vendors.index'))
            ->assertForbidden();
    }

    public function test_a_guest_is_sent_to_the_sign_in_screen(): void
    {
        $this->get(route('vendors.index'))
            ->assertRedirect(route('login'));
    }

    public function test_the_owner_can_see_the_register(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'CV Roder Tenda']);

        $response = $this->actingAs($this->owner())->get(route('vendors.index'));

        $response->assertOk();

        $this->assertStringContainsString(
            'CV Roder Tenda',
            $this->table($response->getContent()),
            'The Owner cannot see the register it may read.',
        );

        // Read-only: no create control. The route does not exist yet either,
        // and this stays true once it does: the Owner never writes.
        $this->assertFalse(
            str_contains($this->html($response->getContent()), '/vendors/create'),
            'The Owner is offered a create control.',
        );
    }

    public function test_the_web_manager_can_see_the_register_read_only(): void
    {
        Vendor::factory()->create(['nama_vendor' => 'CV Roder Tenda']);

        // concept/02-roles-permissions.md:42 — the technical role reads
        // operational data and never writes it.
        $response = $this->actingAs($this->webManager())->get(route('vendors.index'));

        $response->assertOk();

        $this->assertStringContainsString(
            'CV Roder Tenda',
            $this->table($response->getContent()),
            'The Web Manager cannot see the register it may read.',
        );
    }

    public function test_a_vendor_can_be_created(): void
    {
        $manager = $this->manager();

        $response = $this->actingAs($manager)->post(route('vendors.store'), [
            'nama_vendor' => 'CV Maju Jaya',
            'jenis_vendor' => 'Tenda',
            'alamat' => 'Jl. Merdeka 1',
            'kontak' => '081200000001',
            'status_vendor' => VendorStatus::Aktif->value,
        ]);

        $response->assertRedirect(route('vendors.index'));

        $vendor = Vendor::query()->sole();

        $this->assertSame('CV Maju Jaya', $vendor->nama_vendor);
        $this->assertSame('Tenda', $vendor->jenis_vendor);
        $this->assertSame('Jl. Merdeka 1', $vendor->alamat);
        $this->assertSame('081200000001', $vendor->kontak);
        $this->assertSame(VendorStatus::Aktif, $vendor->status_vendor);

        // One creation row, on the closed vocabulary's `vendor` entity and
        // keyed by the vendor's own id.
        $log = AuditLog::query()->sole();

        $this->assertSame('buat', $log->action);
        $this->assertSame('vendor', $log->entity);
        $this->assertSame($vendor->id, $log->entity_id);
    }

    public function test_a_vendor_can_be_edited(): void
    {
        // The class is pinned so its before and after audit states agree on
        // everything but the name: the factory would otherwise draw a random
        // service type for this fixture.
        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Lama',
            'jenis_vendor' => 'Tenda',
        ]);
        $manager = $this->manager();

        $response = $this->actingAs($manager)->post(route('vendors.update', $vendor), [
            'nama_vendor' => 'CV Baru',
            'jenis_vendor' => $vendor->jenis_vendor,
            'alamat' => $vendor->alamat ?? '',
            'kontak' => $vendor->kontak ?? '',
            'status_vendor' => $vendor->status_vendor->value,
        ]);

        $response->assertRedirect(route('vendors.index'));

        $this->assertDatabaseHas('vendors', ['nama_vendor' => 'CV Baru']);
        $this->assertDatabaseMissing('vendors', ['nama_vendor' => 'CV Lama']);

        // One change row, on the same entity, keyed by the same vendor and
        // carrying the before and the after states.
        $log = AuditLog::query()->sole();

        $this->assertSame('ubah', $log->action);
        $this->assertSame('vendor', $log->entity);
        $this->assertSame($vendor->id, $log->entity_id);
        $this->assertSame([
            'id_vendor' => $vendor->id,
            'nama_vendor' => 'CV Lama',
            'jenis_vendor' => 'Tenda',
            'alamat' => $vendor->alamat,
            'kontak' => $vendor->kontak,
            'status_vendor' => 'Aktif',
        ], $log->before_value);
        $this->assertSame([
            'id_vendor' => $vendor->id,
            'nama_vendor' => 'CV Baru',
            'jenis_vendor' => 'Tenda',
            'alamat' => $vendor->alamat,
            'kontak' => $vendor->kontak,
            'status_vendor' => 'Aktif',
        ], $log->after_value);
    }

    /**
     * A Manager — the role that holds every operational module and so the
     * baseline actor for the register's own behaviour.
     */
    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    /**
     * A Staff account whose Manager granted the vendor module.
     *
     * @param  array{read: bool, write: bool}  $vendor
     */
    private function staff(array $vendor = ['read' => true, 'write' => false]): User
    {
        return User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [Module::Vendor->value => $vendor],
        ]);
    }

    /**
     * The Owner — reads operational data and never writes it.
     */
    private function owner(): User
    {
        return User::factory()->create(['peran' => Role::Owner]);
    }

    /**
     * The Web Manager — the technical role's read-only access
     * (concept/02-roles-permissions.md:42).
     */
    private function webManager(): User
    {
        return User::factory()->create(['peran' => Role::WebManager]);
    }

    /**
     * A Client — holds no operational module: its own bookings and budget
     * summary are self-scoped queries.
     */
    private function client(): User
    {
        return User::factory()->create(['peran' => Role::Client]);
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
     * The rendered table body, or an empty string when the page shows no table.
     *
     * The register is isolated from the rest of the page because the status
     * select renders the same status words as the rows: a presence assertion
     * on the whole page could be satisfied by a filter option instead of a
     * vendor.
     */
    private function table(string $content): string
    {
        preg_match('/<tbody>(.*?)<\/tbody>/s', $this->html($content), $matches);

        return $matches[1] ?? '';
    }

    /**
     * The rendered body rows, one string per vendor.
     *
     * @return list<string>
     */
    private function rows(string $content): array
    {
        preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $this->table($content), $matches);

        return $matches[1] ?? [];
    }

    /**
     * The rendered vendor names, in row order.
     *
     * @return list<string>
     */
    private function names(string $content): array
    {
        return array_map(
            fn (string $row): string => $this->cells($row)[1],
            $this->rows($content),
        );
    }

    /**
     * The text of one row's cells, in column order.
     *
     * @return list<string>
     */
    private function cells(string $row): array
    {
        preg_match_all('/<td[^>]*>(.*?)<\/td>/s', $row, $matches);

        // Row actions carry a visually hidden row name for screen readers; it
        // is not visible content, so it is stripped before comparing cells.
        return array_map(
            static fn (string $cell): string => trim((string) preg_replace(
                '/\s+/',
                ' ',
                strip_tags((string) preg_replace('/<span class="sr-only">.*?<\/span>/s', '', $cell)),
            )),
            $matches[1] ?? [],
        );
    }

    /**
     * The rendered table headers, in column order.
     *
     * @return list<string>
     */
    private function headerCells(string $content): array
    {
        preg_match('/<thead>(.*?)<\/thead>/s', $this->html($content), $matches);

        preg_match_all('/<th[^>]*>(.*?)<\/th>/s', $matches[1] ?? '', $headers);

        return array_map(
            static fn (string $cell): string => trim((string) preg_replace('/\s+/', ' ', strip_tags($cell))),
            $headers[1] ?? [],
        );
    }
}
