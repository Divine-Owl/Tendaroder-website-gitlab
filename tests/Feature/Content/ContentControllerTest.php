<?php

namespace Tests\Feature\Content;

use App\Content\ContentType;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\ApprovalSnapshot;
use App\Models\AuditLog;
use App\Models\CatalogItem;
use App\Models\GalleryAlbum;
use App\Models\KontenSitus;
use App\Models\Promotion;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The content workspace — the proposal flow of the public content.
 *
 * concept/02-roles-permissions.md:76-107, concept/pages/content-management.md,
 * concept/11-ui-visual-direction.md:263-265.
 */
class ContentControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The types the rows live on: the six their tables hold.
     */
    private static function types(): array
    {
        return ContentType::proposed();
    }

    public function test_the_list_lists_the_pending_rows(): void
    {
        $author = $this->marketing();

        CatalogItem::factory()->create(['nama' => 'Tenda Satu', 'status' => KontenStatus::Menunggu]);
        Promotion::factory()->create(['judul' => 'Promo Satu', 'status' => KontenStatus::Menunggu]);

        $screen = $this->actingAs($author)->get(route('content.index'));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('Tenda Satu', $html);
        $this->assertStringContainsString('Promo Satu', $html);
        $this->assertStringContainsString('Usulkan', $html);
    }

    public function test_the_list_paginates_at_25_with_its_own_page_name(): void
    {
        $author = $this->marketing();

        for ($i = 0; $i < 30; $i++) {
            Promotion::factory()->create([
                'judul' => 'Promo '.$i,
                'mulai' => today()->toDateString(),
                'selesai' => today()->addDays(30)->toDateString(),
                'status' => KontenStatus::Menunggu,
                'penulis_id' => $author->id,
            ]);
        }

        $page1 = $this->actingAs($author)->get(route('content.index', ['content_page' => 1]));
        $page1->assertOk();

        $page2 = $this->actingAs($author)->get(route('content.index', ['content_page' => 2]));
        $page2->assertOk();

        $html2 = $this->html($page2->getContent());

        $this->assertFalse(
            str_contains($html2, 'Promo 29'),
            'Page 2 still carries the newest promotion of page 1.',
        );
        $this->assertTrue(
            str_contains($html2, 'Promo 0'),
            'Page 2 starts with the oldest promotion.',
        );

        // The content page is the content list's: it moves on its own and the
        // vendor, the budget and the content queues keep their own pages.
        $page1 = $this->actingAs($author)->get(
            route('content.index', ['budget_page' => 1, 'content_page' => 1]),
        );
        $page1->assertOk();

        $this->assertTrue(
            str_contains($this->html($page1->getContent()), 'Promo 29'),
            'Page 1 of the content list holds the newest promotions.',
        );
    }

    public function test_the_list_filters_by_type_and_by_status(): void
    {
        $author = $this->marketing();

        CatalogItem::factory()->create(['nama' => 'Tenda Satu', 'status' => KontenStatus::Menunggu]);
        Promotion::factory()->create(['judul' => 'Promo Satu', 'status' => KontenStatus::Menunggu]);
        Testimonial::factory()->create(['kutipan' => 'Hebat!', 'status' => KontenStatus::Menunggu]);
        KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'judul' => 'Area A',
            'status' => KontenStatus::Menunggu,
        ]);
        CatalogItem::factory()->create(['nama' => 'Tenda Dua', 'status' => KontenStatus::Disetujui]);

        foreach (self::types() as $type) {
            $screen = $this->actingAs($author)->get(
                route('content.index', ['jenis' => $type, 'status' => 'menunggu']),
            );

            $screen->assertOk();
            $html = $this->html($screen->getContent());

            $this->assertTrue(
                str_contains($html, 'Menunggu'),
                "The {$type} list does not carry the status chips.",
            );
        }

        $screen = $this->actingAs($author)->get(
            route('content.index', ['status' => KontenStatus::Disetujui->value]),
        );

        $screen->assertOk();
        $html = $this->html($screen->getContent());

        $this->assertStringNotContainsString('Tenda Satu', $html);
        $this->assertStringContainsString('Tenda Dua', $html);
    }

    public function test_the_empty_state_of_the_list(): void
    {
        $author = $this->marketing();

        $screen = $this->actingAs($author)->get(route('content.index'));

        $screen->assertOk();
        $html = $this->html($screen->getContent());

        $this->assertTrue(
            str_contains($html, 'Belum ada usulan.'),
            'The empty state of the list is missing.',
        );
    }

    public function test_the_list_carries_the_author_names(): void
    {
        $author = $this->marketing();

        CatalogItem::factory()->create([
            'nama' => 'Tenda A',
            'status' => KontenStatus::Menunggu,
            'penulis_id' => $author->id,
        ]);

        $screen = $this->actingAs($author)->get(route('content.index'));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertTrue(
            str_contains($html, $author->nama),
            'The list does not carry the author\'s name.',
        );
    }

    public function test_the_create_form_renders_the_type_fields(): void
    {
        $author = $this->marketing();

        foreach (self::types() as $type) {
            $screen = $this->actingAs($author)->get(route('content.create', $type));

            $screen->assertOk();

            $html = $this->html($screen->getContent());

            $this->assertTrue(
                str_contains($html, 'Usulkan '.ContentType::label($type)['id']),
                "The create form of {$type} does not carry its own label.",
            );
        }
    }

    public function test_the_create_form_renders_the_placeholder_bands(): void
    {
        $author = $this->marketing();

        foreach (ContentType::types() as $type) {
            $screen = $this->actingAs($author)->get(route('content.create', $type));

            $screen->assertOk();

            $html = $this->html($screen->getContent());

            if (ContentType::placeholder($type)) {
                $this->assertTrue(
                    str_contains($html, 'Belum tersedia'),
                    "The placeholder band of {$type} is missing.",
                );
            }
        }
    }

    public function test_the_edit_form_renders_the_row_and_its_values(): void
    {
        $author = $this->marketing();
        $row = CatalogItem::factory()->create(['nama' => 'Tenda B', 'status' => KontenStatus::Disetujui]);

        $screen = $this->actingAs($author)->get(
            route('content.edit', ['catalog', $row->id]),
        );

        $screen->assertOk();
        $html = $this->html($screen->getContent());

        // The header names the row the type's own title column carries
        // (`judul` for the promotion, the area and the article; `nama` for the
        // catalogue; `pemberi` for the testimonial; `nama_acara` for the album),
        // and the form carries the row's values.
        $this->assertStringContainsString('Katalog — Tenda B', $html);
        $this->assertStringContainsString('Ketersediaan', $html);
        $this->assertStringContainsString('Tenda B', $html);
    }

    public function test_the_propose_writes_the_row_without_its_governed_columns(): void
    {
        $author = $this->marketing();

        $screen = $this->actingAs($author)->post(route('content.store', 'catalog'), [
            'nama' => 'Kemah Baru',
            'slug' => 'kemah-baru',
            'deskripsi' => 'Kemah baru.',
            'ketersediaan' => 'Tersedia',
            'ringkasan' => 'Proposal baru.',
        ]);

        $screen->assertRedirect(route('content.index', ['jenis' => 'catalog']));

        $row = CatalogItem::firstWhere('nama', 'Kemah Baru');
        $this->assertNotNull($row);
        $this->assertSame(KontenStatus::Menunggu, $row->status);
        $this->assertSame($author->id, $row->penulis_id);
        $this->assertNull($row->disetujui_oleh);
        $this->assertNull($row->disetujui_pada);
    }

    public function test_the_propose_refuses_the_governed_columns_of_the_payload(): void
    {
        $author = $this->marketing();

        $screen = $this->actingAs($author)->post(route('content.store', 'catalog'), [
            'nama' => 'Kemah Baru',
            'slug' => 'kemah-baru',
            'deskripsi' => 'Kemah baru.',
            'ketersediaan' => 'Tersedia',
            'ringkasan' => 'Proposal baru.',
            'status' => KontenStatus::Disetujui->value,
            'disetujui_oleh' => 1,
            'disetujui_pada' => now()->toDateTimeString(),
        ]);

        $screen->assertRedirect(route('content.index', ['jenis' => 'catalog']));

        $row = CatalogItem::firstWhere('nama', 'Kemah Baru');
        $this->assertNotNull($row);
        $this->assertSame(KontenStatus::Menunggu, $row->status);
        $this->assertNull($row->disetujui_oleh);
        $this->assertNull($row->disetujui_pada);
    }

    public function test_the_propose_writes_one_audit_row(): void
    {
        $author = $this->marketing();

        $screen = $this->actingAs($author)->post(route('content.store', 'catalog'), [
            'nama' => 'Kemah Baru',
            'slug' => 'kemah-baru',
            'deskripsi' => 'Kemah baru.',
            'ketersediaan' => 'Tersedia',
            'ringkasan' => 'Proposal baru.',
        ]);

        $screen->assertRedirect(route('content.index', ['jenis' => 'catalog']));

        $row = CatalogItem::firstWhere('nama', 'Kemah Baru');

        $this->assertSame(
            1,
            AuditLog::query()->where('action', 'buat')->where('entity', 'konten')->where('entity_id', $row->id)->count(),
            'The proposal does not write one audit row.',
        );

        $log = AuditLog::query()
            ->where('action', 'buat')
            ->where('entity', 'konten')
            ->where('entity_id', $row->id)
            ->sole();

        $this->assertSame('catalog', $log->after_value['jenis_konten']);
        $this->assertSame('Kemah Baru', $log->after_value['nama']);
        $this->assertSame('menunggu', $log->after_value['status']);
    }

    public function test_the_edit_proposes_a_change_that_returns_the_row_to_the_pending(): void
    {
        $author = $this->marketing();
        $row = CatalogItem::factory()->create(['nama' => 'Tenda B', 'status' => KontenStatus::Disetujui]);

        $screen = $this->actingAs($author)->get(
            route('content.edit', ['catalog', $row->id]),
        );

        $screen->assertOk();

        $screen = $this->actingAs($author)->post(
            route('content.update', ['catalog', $row->id]),
            [
                'nama' => 'Tenda B',
                'slug' => 'tenda-b',
                'deskripsi' => 'Tenda B.',
                'kapasitas' => 'kuota',
                'ketersediaan' => 'Tersedia',
                'ringkasan' => 'Para para.',
            ],
        );

        $screen->assertRedirect(route('content.index', ['jenis' => 'catalog']));

        // The decision is superseded: the published row returns to menunggu.
        $row->refresh();
        $this->assertSame(KontenStatus::Menunggu, $row->status);
        $this->assertNull($row->disetujui_oleh);
        $this->assertNull($row->disetujui_pada);
        $this->assertSame('tenda-b', $row->slug);
    }

    public function test_the_edit_that_changes_nothing_writes_no_audit_row(): void
    {
        $author = $this->marketing();
        $row = CatalogItem::factory()->create([
            'nama' => 'Tenda Y',
            'slug' => 'tenda-y',
            'status' => KontenStatus::Menunggu,
        ]);

        // An edit.writeValue the row's own facts back: the audit carries every
        // field the map names, so the before and the after are equal and the
        // contest writes nothing.
        $screen = $this->actingAs($author)->post(
            route('content.update', ['catalog', $row->id]),
            [
                'nama' => $row->nama,
                'slug' => $row->slug,
                'deskripsi' => $row->deskripsi,
                'kapasitas' => $row->kapasitas,
                'ketersediaan' => $row->ketersediaan->value,
                'ringkasan' => 'Para para.',
            ],
        );

        $screen->assertRedirect(route('content.index', ['jenis' => 'catalog']));

        // The audit carries the change: an edit that stores the row back on
        // itself writes no `ubah` row — the before and the after are the same.
        $this->assertSame(
            0,
            AuditLog::query()->where('action', 'ubah')->where('entity', 'konten')->where('entity_id', $row->id)->count(),
        );
    }

    public function test_the_delete_writes_one_audit_row(): void
    {
        $author = $this->marketing();
        $row = CatalogItem::factory()->create(['nama' => 'Tenda D']);

        $this->actingAs($author)->get(route('content.delete', ['catalog', $row->id]));

        $screen = $this->actingAs($author)->post(route('content.destroy', ['catalog', $row->id]));

        $screen->assertRedirect(route('content.index'));

        $this->assertSoftDeleted($row);

        $this->assertSame(
            1,
            AuditLog::query()->where('action', 'hapus')->where('entity', 'konten')->where('entity_id', $row->id)->count(),
        );
    }

    public function test_the_queue_lists_the_pending_rows(): void
    {
        $author = $this->marketing();
        $owner = $this->owner();

        CatalogItem::factory()->create(['nama' => 'Tenda Satu', 'status' => KontenStatus::Menunggu]);
        Promotion::factory()->create([
            'judul' => 'Promo Satu',
            'mulai' => today()->toDateString(),
            'selesai' => today()->addDays(30)->toDateString(),
            'status' => KontenStatus::Menunggu,
        ]);
        Testimonial::factory()->create(['kutipan' => 'Hebat!', 'status' => KontenStatus::Menunggu]);
        KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'judul' => 'Area A',
            'status' => KontenStatus::Menunggu,
        ]);
        CatalogItem::factory()->create(['nama' => 'Tenda Dua', 'status' => KontenStatus::Disetujui]);

        $screen = $this->actingAs($owner)->get(route('owner.approvals.index'));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('Tenda Satu', $html);
        $this->assertStringContainsString('Promo Satu', $html);
        $this->assertStringContainsString('Hebat!', $html);
        $this->assertStringContainsString('Area A', $html);
        $this->assertStringContainsString('Usulan konten', $html);
        $this->assertStringNotContainsString('Tenda Dua', $html);
    }

    public function test_the_queue_paginates_with_its_own_page_name(): void
    {
        $author = $this->marketing();
        $owner = $this->owner();

        for ($i = 0; $i < 30; $i++) {
            Promotion::factory()->create([
                'judul' => 'Promo '.$i,
                'mulai' => today()->toDateString(),
                'selesai' => today()->addDays(30)->toDateString(),
                'status' => KontenStatus::Menunggu,
                'penulis_id' => $author->id,
            ]);
        }

        $page1 = $this->actingAs($owner)->get(route('owner.approvals.index', ['content_page' => 1]));
        $page1->assertOk();

        $page2 = $this->actingAs($owner)->get(route('owner.approvals.index', ['content_page' => 2]));
        $page2->assertOk();

        $html2 = $this->html($page2->getContent());

        $this->assertTrue(
            str_contains($html2, 'Promo 0'),
            'Page 2 of the content queue shows the oldest promotions.',
        );
        $this->assertFalse(
            str_contains($html2, 'Promo 29'),
            'Page 2 of the content queue still shows the newest promotion.',
        );
    }

    public function test_the_queue_filters_by_type(): void
    {
        $author = $this->marketing();
        $owner = $this->owner();

        CatalogItem::factory()->create(['nama' => 'Tenda Satu', 'status' => KontenStatus::Menunggu]);
        Promotion::factory()->create([
            'judul' => 'Promo Satu',
            'status' => KontenStatus::Menunggu,
        ]);

        $screen = $this->actingAs($owner)->get(
            route('owner.approvals.index', ['jenis' => 'catalog']),
        );

        $screen->assertOk();
        $html = $this->html($screen->getContent());

        $this->assertTrue(str_contains($html, 'Tenda Satu'), 'The type filter drops the row.');
        $this->assertStringNotContainsString('Promo Satu', $html);
    }

    public function test_the_queue_empty_state_says_so(): void
    {
        $owner = $this->owner();

        $screen = $this->actingAs($owner)->get(route('owner.approvals.index'));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertTrue(
            str_contains($html, 'Belum ada usulan konten.'),
            'The queue empty state is missing.',
        );
    }

    public function test_approving_a_content_proposal_writes_the_status_the_snapshot_and_the_audit_row(): void
    {
        $author = $this->marketing();
        $owner = $this->owner();
        $row = CatalogItem::factory()->create(['nama' => 'Tenda A', 'status' => KontenStatus::Menunggu]);

        $screen = $this->actingAs($owner)->post(
            route('owner.approvals.content.approve', ['catalog', $row->id]),
        );

        $screen->assertRedirect(route('owner.approvals.index'));

        $row->refresh();
        $this->assertSame(KontenStatus::Disetujui, $row->status);
        $this->assertSame($owner->id, $row->disetujui_oleh);
        $this->assertNotNull($row->disetujui_pada);

        $this->assertSame(
            1,
            ApprovalSnapshot::query()->where('entity_type', 'content')->where('entity_id', $row->id)->count(),
            'The approval does not write one snapshot.',
        );

        $snapshot = ApprovalSnapshot::query()->where('entity_type', 'content')->where('entity_id', $row->id)->sole();

        $this->assertSame('catalog', $snapshot->data_frozen['jenis_konten']);
        $this->assertSame('catalog_items', $snapshot->data_frozen['table']);
        $this->assertSame($row->id, $snapshot->data_frozen['id']);

        $this->assertSame(
            1,
            AuditLog::query()->where('action', 'setujui')->where('entity', 'konten')->where('entity_id', $row->id)->count(),
            'The approval writes one setujui audit row.',
        );

        $log = AuditLog::query()
            ->where('action', 'setujui')
            ->where('entity', 'konten')
            ->where('entity_id', $row->id)
            ->sole();

        $this->assertSame('catalog', $log->before_value['jenis_konten']);
        $this->assertSame('menunggu', $log->before_value['status']);
        $this->assertSame('disetujui', $log->after_value['status']);
        $this->assertSame($owner->id, $log->after_value['disetujui_oleh']);
    }

    public function test_rejecting_a_content_proposal_stores_the_reason_and_writes_one_audit_row(): void
    {
        $author = $this->marketing();
        $owner = $this->owner();
        $row = CatalogItem::factory()->create(['nama' => 'Tenda A', 'status' => KontenStatus::Menunggu]);
        $reason = 'Alasan penolakan yang jelas.';

        $screen = $this->actingAs($owner)->post(
            route('owner.approvals.content.reject', ['catalog', $row->id]),
            ['alasan_penolakan' => $reason],
        );

        $screen->assertRedirect(route('owner.approvals.index'));

        $row->refresh();
        $this->assertSame(KontenStatus::Ditolak, $row->status);
        $this->assertSame($reason, $row->catatan_penolakan);

        $log = AuditLog::query()
            ->where('action', 'tolak')
            ->where('entity', 'konten')
            ->where('entity_id', $row->id)
            ->sole();

        $this->assertSame('menunggu', $log->before_value['status']);
        $this->assertSame('ditolak', $log->after_value['status']);
        $this->assertSame($reason, $log->after_value['catatan_penolakan']);
    }

    public function test_a_rejection_without_a_reason_is_refused(): void
    {
        $author = $this->marketing();
        $owner = $this->owner();
        $row = CatalogItem::factory()->create(['nama' => 'Tenda A', 'status' => KontenStatus::Menunggu]);

        $screen = $this->actingAs($owner)->post(
            route('owner.approvals.content.reject', ['catalog', $row->id]),
            ['alasan_penolakan' => ''],
        );

        $screen->assertRedirect(route('owner.approvals.index'));

        $row->refresh();
        $this->assertSame(KontenStatus::Menunggu, $row->status);
        $this->assertNull($row->catatan_penolakan);
        $this->assertSame(0, ApprovalSnapshot::query()->where('entity_id', $row->id)->count());
        $this->assertSame(0, AuditLog::query()->where('entity_id', $row->id)->count());
    }

    public function test_a_decision_on_a_row_that_is_no_longer_pending_writes_nothing(): void
    {
        $author = $this->marketing();
        $owner = $this->owner();
        $row = CatalogItem::factory()->create(['nama' => 'Tenda A', 'status' => KontenStatus::Menunggu]);

        $this->actingAs($owner)->post(route('owner.approvals.content.approve', ['catalog', $row->id]));

        $this->assertSame(1, ApprovalSnapshot::query()->where('entity_id', $row->id)->count());
        $this->assertSame(1, AuditLog::query()->where('entity_id', $row->id)->count());

        $staleApprove = $this->actingAs($owner)->post(
            route('owner.approvals.content.approve', ['catalog', $row->id]),
        );
        $staleApprove->assertRedirect(route('owner.approvals.index'));

        $staleReject = $this->actingAs($owner)->post(
            route('owner.approvals.content.reject', ['catalog', $row->id]),
            ['alasan_penolakan' => 'Terlambat.'],
        );
        $staleReject->assertRedirect(route('owner.approvals.index'));

        $this->assertSame(1, ApprovalSnapshot::query()->where('entity_id', $row->id)->count());
        $this->assertSame(1, AuditLog::query()->where('entity_id', $row->id)->count());
    }

    public function test_a_decision_on_a_row_that_was_not_pending_writes_nothing(): void
    {
        $author = $this->marketing();
        $owner = $this->owner();
        $row = CatalogItem::factory()->create(['nama' => 'Tenda A', 'status' => KontenStatus::Draf]);

        $approve = $this->actingAs($owner)->post(
            route('owner.approvals.content.approve', ['catalog', $row->id]),
        );
        $approve->assertRedirect(route('owner.approvals.index'));

        $reject = $this->actingAs($owner)->post(
            route('owner.approvals.content.reject', ['catalog', $row->id]),
            ['alasan_penolakan' => 'Masalah.'],
        );
        $reject->assertRedirect(route('owner.approvals.index'));

        $row->refresh();
        $this->assertSame(KontenStatus::Draf, $row->status);
        $this->assertSame(0, ApprovalSnapshot::query()->where('entity_id', $row->id)->count());
        $this->assertSame(0, AuditLog::query()->where('entity_id', $row->id)->count());
    }

    public function test_a_non_owner_cannot_decide_the_queue(): void
    {
        $author = $this->marketing();
        $manager = $this->manager();
        $owner = $this->owner();
        $row = CatalogItem::factory()->create(['nama' => 'Tenda A', 'status' => KontenStatus::Menunggu]);

        foreach ([$manager, $author] as $actor) {
            $this->actingAs($actor)->post(
                route('owner.approvals.content.approve', ['catalog', $row->id]),
            )->assertForbidden();

            $this->actingAs($actor)->post(
                route('owner.approvals.content.reject', ['catalog', $row->id]),
            )->assertForbidden();

            $this->actingAs($actor)->get(route('owner.approvals.index'))->assertForbidden();
        }

        // The rows the Owner reads: the list (read) carries it, the form
        // (write) refuses it.
        $this->actingAs($owner)->get(route('content.index'))->assertOk();
        $this->actingAs($owner)->post(
            route('content.store', 'catalog'),
        )->assertForbidden();
    }

    // ─── the fixes of the review ───────────────────────────────────────────

    public function test_the_deleted_rows_leave_the_union(): void
    {
        $author = $this->marketing();
        $owner = $this->owner();

        // The four tables the delete soft-deletes and, per the factory, the
        // pending status every proposal starts with: the queue the deletion
        // must leave behind.
        $rows = [
            'catalog' => CatalogItem::factory()->pending()->create(['nama' => 'Tenda Dihapus']),
            'promotion' => Promotion::factory()->create(['judul' => 'Promo Dihapus']),
            'testimonial' => Testimonial::factory()->create(['pemberi' => 'Si Pemberi Dihapus']),
            'gallery' => GalleryAlbum::factory()->standalone()->create(['nama_acara' => 'Acara Dihapus']),
        ];

        // Every deleted row was pending a decision when it was walked out:
        // the delete keeps the audit row that names the row, the lists stop
        // carrying a row their controls cannot answer for.
        foreach ($rows as $type => $row) {
            $this->assertSame(KontenStatus::Menunggu, $row->status);

            $this->actingAs($author)->post(route('content.destroy', [$type, $row->id]));
            $this->assertSoftDeleted($row);

            $this->assertSame(
                1,
                AuditLog::query()->where('action', 'hapus')->where('entity', 'konten')->where('entity_id', $row->id)->count(),
                "The audit row of the deleted {$type} row is missing.",
            );
        }

        // The deleted rows are absent from the two screens that list them.
        $workspace = $this->actingAs($author)->get(route('content.index'));
        $workspace->assertStatus(200);
        $workspaceHtml = $this->html($workspace->getContent());

        $queue = $this->actingAs($owner)->get(route('owner.approvals.index'));
        $queue->assertStatus(200);
        $queueHtml = $this->html($queue->getContent());

        foreach ($rows as $type => $row) {
            $name = match ($type) {
                'catalog' => $row->nama,
                'promotion' => $row->judul,
                'testimonial' => $row->pemberi,
                'gallery' => $row->nama_acara,
            };

            $this->assertStringNotContainsString(
                $name,
                $workspaceHtml,
                "The workspace list still carries the deleted {$type} row.",
            );

            $this->assertStringNotContainsString(
                $name,
                $queueHtml,
                "The queue still carries the deleted {$type} row.",
            );

            // The row's controls refuse a row that no longer lives: the edit
            // and the delete screen as well as the decisive forms of the
            // queue. The reject needs a reason that passes the request's
            // validation — an empty one its validation answers on its own
            // (the 302 the error carries) so the resolver never runs.
            $this->actingAs($author)->get(route('content.edit', [$type, $row->id]))->assertStatus(404);
            $this->actingAs($author)->get(route('content.delete', [$type, $row->id]))->assertStatus(404);
            $this->actingAs($owner)->post(route('owner.approvals.content.approve', [$type, $row->id]))->assertStatus(404);
            $this->actingAs($owner)->post(route('owner.approvals.content.reject', [$type, $row->id]), [
                'alasan_penolakan' => 'Alasan yang jelas.',
            ])->assertStatus(404);
        }
    }

    public function test_the_delete_screen_is_reachable_from_the_list(): void
    {
        $author = $this->marketing();
        $row = CatalogItem::factory()->create(['nama' => 'Tenda L']);

        $html = $this->html($this->actingAs($author)->get(route('content.index'))->getContent());

        $this->assertStringContainsString(
            'Hapus',
            $html,
            "The workspace list's Aksi column does not hand over the delete.",
        );
        $this->assertStringContainsString(
            'href="'.route('content.delete', ['catalog', $row->id]).'"',
            $html,
            'The workspace list does not link the row to the delete screen.',
        );

        // The row the delete names: the type's label and the column the list
        // names the row at.
        $screen = $this->actingAs($author)->get(route('content.delete', ['catalog', $row->id]));
        $deleteHtml = $this->html($screen->getContent());

        $screen->assertOk();
        $this->assertStringContainsString('Baris ini: Katalog — '.$row->id, $deleteHtml);
        $this->assertStringContainsString('Tenda L', $deleteHtml);
    }

    public function test_the_delete_screen_names_the_row_after_the_type(): void
    {
        $author = $this->marketing();

        $catalog = CatalogItem::factory()->create(['nama' => 'Tenda L']);
        $promotion = Promotion::factory()->create(['judul' => 'Promo L']);

        $deletes = [
            ['catalog', $catalog, 'Katalog', $catalog->nama],
            ['promotion', $promotion, 'Promo', $promotion->judul],
        ];

        foreach ($deletes as [$type, $row, $expectedLabel, $expectedName]) {
            $screen = $this->actingAs($author)->get(route('content.delete', [$type, $row->id]));
            $screen->assertOk();

            $html = $this->html($screen->getContent());

            $this->assertStringContainsString(
                "Baris ini: {$expectedLabel} — {$row->id}",
                $html,
                "The delete of the {$type} row names it with the type's label.",
            );

            $this->assertStringContainsString(
                $expectedName,
                $html,
                "The delete of the {$type} row does not name its own title column.",
            );
        }
    }

    public function test_an_edited_row_returns_to_the_queue_when_it_is_no_longer_pending(): void
    {
        $author = $this->marketing();
        $owner = $this->owner();

        $published = CatalogItem::factory()->create(['nama' => 'Tenda Terbit', 'status' => KontenStatus::Disetujui]);
        $rejected = CatalogItem::factory()->create(['nama' => 'Tenda Ditolak', 'status' => KontenStatus::Ditolak]);
        $draft = CatalogItem::factory()->create(['nama' => 'Tenda Draf', 'status' => KontenStatus::Draf]);

        $payloads = [
            $published->id => ['nama' => 'Tenda Terbarukan', 'slug' => 'tenda-terbarukan', 'deskripsi' => 'Tenda Terbarukan.', 'ketersediaan' => 'Tersedia', 'ringkasan' => 'Proposal baru.'],
            $rejected->id => ['nama' => 'Tenda Kembali', 'slug' => 'tenda-kembali', 'deskripsi' => 'Tenda Kembali.', 'ketersediaan' => 'Tersedia', 'ringkasan' => 'Proposal baru.'],
            $draft->id => ['nama' => 'Tenda Dibuka', 'slug' => 'tenda-dibuka', 'deskripsi' => 'Tenda Dibuka.', 'ketersediaan' => 'Tersedia', 'ringkasan' => 'Proposal baru.'],
        ];

        foreach ($payloads as $id => $payload) {
            $this->actingAs($author)->post(
                route('content.update', ['catalog', $id]),
                $payload,
            )->assertRedirect(route('content.index', ['jenis' => 'catalog']));

            $row = CatalogItem::query()->find($id);

            // The name the test created migrated to the pending: the row stays
            // in the union, and no duplicate slug was written.
            $this->assertSame(KontenStatus::Menunggu, $row->status);
            $this->assertNull($row->disetujui_oleh);
            $this->assertNull($row->disetujui_pada);
        }

        // The queue shows the re-proposal, its row named by the type.
        $queueHtml = $this->html($this->actingAs($owner)->get(route('owner.approvals.index'))->getContent());

        $this->assertStringContainsString('Tenda Terbarukan', $queueHtml, 'The queue does not carry the re-proposal.');
    }

    public function test_the_type_filter_carries_the_all_types_option(): void
    {
        foreach ([
            ['content.index', $this->marketing()],
            ['owner.approvals.index', $this->owner()],
        ] as [$route, $account]) {
            $html = $this->html($this->actingAs($account)->get(route($route))->getContent());

            $this->assertStringContainsString(
                'Semua jenis',
                $html,
                "The {$route} filter has no all-types option, so it lies when it is not filtering.",
            );
        }

        // The empty value stays unfiltered: the controller reads the type
        // filter's empty value as no filter at all.
        $row = CatalogItem::factory()->create(['nama' => 'Tenda L']);

        $screen = $this->actingAs($this->marketing())->get(route('content.index', ['type' => '']));
        $screen->assertOk();
        $html = $this->html($screen->getContent());

        $this->assertStringContainsString(
            'Tenda L',
            $html,
            'The unfiltered list by type drops the row.',
        );
    }

    public function test_the_content_rejection_request_requires_a_reason_of_the_known_length(): void
    {
        $owner = $this->owner();
        $row = CatalogItem::factory()->create(['nama' => 'Tenda A', 'status' => KontenStatus::Menunggu]);

        // The refused reasons: empty, one character under the minimum, and
        // one character over the maximum, each answered by the request's own
        // bilingual copy.
        $rejections = [
            '' => ['Alasan penolakan wajib diisi', 'The rejection reason is required'],
            'a' => ['Alasan penolakan minimal 3 karakter', 'The rejection reason must be at least 3 characters'],
            str_repeat('a', 5001) => ['Alasan penolakan maksimal 500 karakter', 'The rejection reason may be at most 500 characters'],
        ];

        foreach ($rejections as $reason => $copy) {
            $this->actingAs($owner)->post(
                route('owner.approvals.content.reject', ['catalog', $row->id]),
                ['alasan_penolakan' => $reason],
            )->assertRedirect(route('owner.approvals.index'));

            $row->refresh();

            // The refusal returns the row to the queue: nothing moved, the
            // reason was not stored.
            $this->assertSame(KontenStatus::Menunggu, $row->status);
            $this->assertNull($row->catatan_penolakan, 'The reason was stored despite the refusal.');

            // The refusal speaks both languages, resolved from the stable key.
            $this->withSessionCookie()
                ->get(route('owner.approvals.index'))
                ->assertOk()
                ->assertSeeInOrder($copy);
        }
    }

    public function test_the_stale_content_decision_flashes_its_bilingual_notice(): void
    {
        $owner = $this->owner();
        $row = CatalogItem::factory()->create(['nama' => 'Tenda A', 'status' => KontenStatus::Menunggu]);

        $this->actingAs($owner)->post(route('owner.approvals.content.approve', ['catalog', $row->id]));

        // A second decision is a no-op: the queue keeps the notice's pair,
        // like the vendor and the budget queues (one rule for all three).
        $this->actingAs($owner)->post(route('owner.approvals.content.approve', ['catalog', $row->id]));

        $this->withSessionCookie()
            ->get(route('owner.approvals.index'))
            ->assertOk()
            ->assertSee('Keputusan atas baris ini sudah diambil.');
    }

    public function test_a_staff_account_without_the_content_module_sees_nothing(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [],
        ]);

        // The workspace's list wears the read-module gate; the form, the edit
        // and the delete wear the write-module gate — every account that may
        // not touch the module is refused server-side.
        $this->actingAs($staff)->get(route('content.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('content.create', 'catalog'))->assertForbidden();
        $this->actingAs($staff)->post(route('content.store', 'catalog'))->assertForbidden();
        $this->actingAs($staff)->get(route('content.delete', ['catalog', 1]))->assertForbidden();
        $this->actingAs($staff)->post(route('content.destroy', ['catalog', 1]))->assertForbidden();
    }

    // ─── helpers ───────────────────────────────────────────────────────────────

    private function owner(): User
    {
        return User::factory()->create(['peran' => Role::Owner]);
    }

    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    private function marketing(): User
    {
        return User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Marketing,
            'izin_modul' => ['content' => ['read' => true, 'write' => true]],
        ]);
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
     * Carry this test's session across the next request, so a flash the
     * request wrote lands on the next screen rather than vanishing with the
     * redirect.
     */
    private function withSessionCookie(): static
    {
        return $this->withCookies([session()->getName() => session()->getId()]);
    }
}
