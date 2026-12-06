<?php

namespace Tests\Feature\Manager;

use App\Enums\CatalogAvailability;
use App\Enums\CatalogItemType;
use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\CatalogCategory;
use App\Models\CatalogItem;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The Manager's catalogue items (`/manager/items`).
 *
 * The Manager owns the catalogue's structure (owner decision 2026-11-09): it
 * files and edits any item, assigns any vendor (or none), and files under any
 * category — active or retired. Every action is behind the `manage-catalog`
 * gate, on the screens and the POSTs alike.
 */
class CatalogItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_manager_creates_an_item_for_a_vendor_and_files_it(): void
    {
        $manager = $this->manager();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Panggung Jaya']);
        $category = CatalogCategory::factory()->create();

        $response = $this->actingAs($manager)->post(route('manager.items.create'), $this->payload([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
        ]));

        $response->assertRedirect(route('manager.items.index'));

        $item = CatalogItem::query()->where('nama', 'Sound System')->sole();

        $this->assertSame($vendor->id, $item->vendor_id);
        $this->assertSame($category->id, $item->category_id);
        $this->assertSame(KontenStatus::Disetujui, $item->status);
        $this->assertSame($manager->id, $item->penulis_id);
        $this->assertSame(3_000_000, $item->harga);

        $this->assertDatabaseHas('audit_logs', [
            'entity' => 'konten',
            'action' => 'buat',
            'entity_id' => $item->id,
            'actor_id' => $manager->id,
        ]);
    }

    public function test_the_manager_may_leave_an_item_company_owned(): void
    {
        $manager = $this->manager();

        $this->actingAs($manager)->post(route('manager.items.create'), $this->payload([
            'vendor_id' => '',
        ]))->assertRedirect(route('manager.items.index'));

        $item = CatalogItem::query()->where('nama', 'Sound System')->sole();
        $this->assertNull($item->vendor_id);
    }

    public function test_the_manager_can_file_under_a_retired_category(): void
    {
        $manager = $this->manager();
        $category = CatalogCategory::factory()->nonaktif()->create();

        $this->actingAs($manager)->post(route('manager.items.create'), $this->payload([
            'category_id' => $category->id,
        ]))->assertRedirect(route('manager.items.index'));

        $item = CatalogItem::query()->where('nama', 'Sound System')->sole();
        $this->assertSame($category->id, $item->category_id);
    }

    public function test_the_manager_can_edit_an_item_it_did_not_write(): void
    {
        $manager = $this->manager();
        $vendor = Vendor::factory()->create();

        $item = CatalogItem::factory()
            ->ownedBy($vendor)
            ->single(1_000_000)
            ->create(['nama' => 'Item Vendor']);

        $this->actingAs($manager)->post(route('manager.items.update', $item), $this->payload([
            'nama' => 'Item Diubah',
            'vendor_id' => $vendor->id,
        ]))->assertRedirect(route('manager.items.index'));

        $item->refresh();
        $this->assertSame('Item Diubah', $item->nama);
        $this->assertSame($vendor->id, $item->vendor_id);

        $log = AuditLog::query()->where('entity', 'konten')->where('action', 'ubah')->sole();
        $this->assertSame('Item Vendor', $log->before_value['nama']);
        $this->assertSame('Item Diubah', $log->after_value['nama']);
    }

    public function test_the_manager_destroy_soft_deletes_the_row_and_writes_an_audit_row(): void
    {
        $manager = $this->manager();
        $item = CatalogItem::factory()->single(1_000_000)->create(['nama' => 'Sound System']);

        $this->actingAs($manager)->post(route('manager.items.destroy', $item))
            ->assertRedirect(route('manager.items.index'));

        $this->assertSoftDeleted('catalog_items', ['id' => $item->id]);
        $this->assertDatabaseHas('catalog_items', ['id' => $item->id]);

        $log = AuditLog::query()->where('entity', 'konten')->sole();
        $this->assertSame('ubah', $log->action);
        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame($item->id, $log->entity_id);
    }

    public function test_the_index_lists_every_item_with_its_vendor(): void
    {
        $manager = $this->manager();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Panggung Jaya']);

        CatalogItem::factory()->ownedBy($vendor)->single(1_000_000)->create(['nama' => 'Sound System']);

        $response = $this->actingAs($manager)->get(route('manager.items.index'));

        $response->assertOk()
            ->assertSee('Sound System')
            ->assertSee('PT Panggung Jaya');
    }

    public function test_a_staff_or_client_account_is_refused_on_every_manager_route(): void
    {
        $item = CatalogItem::factory()->approved()->single(1_000_000)->create(['nama' => 'Tenda Aman']);

        foreach ([Role::Staff, Role::Client, Role::Vendor] as $role) {
            $user = User::factory()->create(['peran' => $role]);

            $this->actingAs($user)->get(route('manager.items.index'))->assertForbidden();
            $this->actingAs($user)->get(route('manager.items.create'))->assertForbidden();
            $this->actingAs($user)->post(route('manager.items.create'), $this->payload())->assertForbidden();
            $this->actingAs($user)->get(route('manager.items.edit', $item))->assertForbidden();
            $this->actingAs($user)->post(route('manager.items.update', $item), $this->payload())->assertForbidden();
            $this->actingAs($user)->post(route('manager.items.destroy', $item))->assertForbidden();
        }

        $item->refresh();
        $this->assertSame('Tenda Aman', $item->nama);
        $this->assertNull($item->deleted_at);
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_the_tabs_filter_items_by_status(): void
    {
        $manager = $this->manager();
        CatalogItem::factory()->approved()->single(1_000_000)->create(['nama' => 'A Disetujui']);
        CatalogItem::factory()->pending()->single(1_000_000)->create(['nama' => 'P Menunggu']);
        CatalogItem::factory()->single(1_000_000)->create(['nama' => 'D Draf']);
        CatalogItem::factory()->state(fn (): array => ['status' => KontenStatus::Ditolak])->single(1_000_000)->create(['nama' => 'R Ditolak']);

        $this->actingAs($manager)->get(route('manager.items.index', ['tab' => 'konfirmed']))
            ->assertOk()->assertSee('A Disetujui')->assertDontSee('P Menunggu')->assertDontSee('R Ditolak');

        $this->actingAs($manager)->get(route('manager.items.index', ['tab' => 'pending']))
            ->assertOk()->assertSee('P Menunggu')->assertSee('D Draf')->assertDontSee('A Disetujui')->assertDontSee('R Ditolak');

        $this->actingAs($manager)->get(route('manager.items.index', ['tab' => 'rejected']))
            ->assertOk()->assertSee('R Ditolak')->assertDontSee('P Menunggu')->assertDontSee('A Disetujui');
    }

    public function test_an_unknown_tab_shows_all_items(): void
    {
        $manager = $this->manager();
        CatalogItem::factory()->approved()->single(1_000_000)->create(['nama' => 'A Disetujui']);
        CatalogItem::factory()->pending()->single(1_000_000)->create(['nama' => 'P Menunggu']);

        $this->actingAs($manager)->get(route('manager.items.index', ['tab' => 'ganjil']))
            ->assertOk()->assertSee('A Disetujui')->assertSee('P Menunggu');
    }

    public function test_search_matches_name_category_vendor_and_description(): void
    {
        $manager = $this->manager();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Khusus Cari']);
        $category = CatalogCategory::factory()->create(['nama' => 'Payung Khusus']);

        CatalogItem::factory()->ownedBy($vendor)->inCategory($category)->single(1_000_000)
            ->create(['nama' => 'Sound System', 'deskripsi' => 'Satu unit panggung']);
        CatalogItem::factory()->single(1_000_000)->create(['nama' => 'Meja Potong']);

        $base = route('manager.items.index');

        $this->actingAs($manager)->get($base.'?cari=Sound')
            ->assertOk()->assertSee('Sound System')->assertDontSee('Meja Potong');

        $this->actingAs($manager)->get($base.'?cari=PT+Khusus+Cari')
            ->assertOk()->assertSee('Sound System')->assertDontSee('Meja Potong');

        $this->actingAs($manager)->get($base.'?cari=Payung+Khusus')
            ->assertOk()->assertSee('Sound System')->assertDontSee('Meja Potong');

        $this->actingAs($manager)->get($base.'?cari=panggung')
            ->assertOk()->assertSee('Sound System')->assertDontSee('Meja Potong');
    }

    public function test_search_composes_with_a_tab(): void
    {
        $manager = $this->manager();
        CatalogItem::factory()->approved()->single(1_000_000)->create(['nama' => 'Tenda A']);
        CatalogItem::factory()->pending()->single(1_000_000)->create(['nama' => 'Tenda P']);

        $this->actingAs($manager)->get(route('manager.items.index', ['tab' => 'konfirmed', 'cari' => 'Tenda']))
            ->assertOk()->assertSee('Tenda A')->assertDontSee('Tenda P');
    }

    public function test_a_manager_can_approve_a_pending_item(): void
    {
        $manager = $this->manager();
        $item = CatalogItem::factory()->pending()->single(1_000_000)->create(['nama' => 'Tenda Menunggu']);

        $this->actingAs($manager)->post(route('manager.items.approve', $item))
            ->assertRedirect(route('manager.items.index'));

        $item->refresh();
        $this->assertSame(KontenStatus::Disetujui, $item->status);
        $this->assertSame($manager->id, $item->disetujui_oleh);
        $this->assertNotNull($item->disetujui_pada);
        $this->assertNull($item->catatan_penolakan);

        $log = AuditLog::query()->where('entity', 'konten')->where('action', 'ubah')->where('entity_id', $item->id)->sole();
        $this->assertSame(KontenStatus::Menunggu->value, $log->before_value['status']);
        $this->assertSame(KontenStatus::Disetujui->value, $log->after_value['status']);
        $this->assertSame($manager->id, $log->actor_id);
    }

    public function test_approve_keeps_the_tab_and_flashes_a_notice(): void
    {
        $manager = $this->manager();
        $item = CatalogItem::factory()->pending()->single(1_000_000)->create(['nama' => 'Tenda Menunggu']);

        $this->actingAs($manager)
            ->post(route('manager.items.approve', $item), ['tab' => 'pending', 'cari' => 'tenda'])
            ->assertRedirect(route('manager.items.index', ['tab' => 'pending', 'cari' => 'tenda']))
            ->assertSessionHas('notice');

        $this->assertSame(KontenStatus::Disetujui, $item->fresh()->status);
    }

    public function test_a_manager_can_reject_a_pending_item_with_a_note(): void
    {
        $manager = $this->manager();
        $item = CatalogItem::factory()->pending()->single(1_000_000)->create(['nama' => 'Tenda Menunggu']);

        $this->actingAs($manager)->post(route('manager.items.reject', $item), ['catatan' => 'Foto buram'])
            ->assertRedirect(route('manager.items.index'));

        $item->refresh();
        $this->assertSame(KontenStatus::Ditolak, $item->status);
        $this->assertSame('Foto buram', $item->catatan_penolakan);
        $this->assertNull($item->disetujui_oleh);

        $log = AuditLog::query()->where('entity', 'konten')->where('action', 'ubah')->where('entity_id', $item->id)->sole();
        $this->assertSame(KontenStatus::Ditolak->value, $log->after_value['status']);
        $this->assertSame('Foto buram', $log->after_value['catatan_penolakan']);
    }

    public function test_rejecting_a_pending_item_without_a_note_is_refused(): void
    {
        $manager = $this->manager();
        $item = CatalogItem::factory()->pending()->single(1_000_000)->create();

        $this->actingAs($manager)->from(route('manager.items.index'))
            ->post(route('manager.items.reject', $item), ['catatan' => ''])
            ->assertSessionHasErrors('catatan');

        $item->refresh();
        $this->assertSame(KontenStatus::Menunggu, $item->status);
        $this->assertNull($item->catatan_penolakan);
    }

    public function test_a_non_manager_account_cannot_approve_or_reject(): void
    {
        $item = CatalogItem::factory()->pending()->single(1_000_000)->create();

        foreach ([Role::Staff, Role::Client, Role::Vendor] as $role) {
            $user = User::factory()->create(['peran' => $role]);

            $this->actingAs($user)->post(route('manager.items.approve', $item))->assertForbidden();
            $this->actingAs($user)->post(route('manager.items.reject', $item), ['catatan' => 'test'])->assertForbidden();
        }

        $item->refresh();
        $this->assertSame(KontenStatus::Menunggu, $item->status);
        $this->assertNull($item->catatan_penolakan);
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_the_item_form_uploads_a_single_image(): void
    {
        Storage::fake('media');
        $manager = $this->manager();
        $vendor = Vendor::factory()->create();

        $this->actingAs($manager)->post(route('manager.items.create'), $this->payload([
            'vendor_id' => $vendor->id,
            'media' => UploadedFile::fake()->image('tenda.jpg'),
        ]))->assertRedirect(route('manager.items.index'));

        $item = CatalogItem::query()->where('nama', 'Sound System')->sole();
        $this->assertNotNull($item->media_id);

        $media = $item->media;
        $this->assertNotNull($media);
        $this->assertStringStartsWith('media/katalog/', $media->path);
    }

    /**
     * The single-item payload, with the given overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Sound System',
            'deskripsi' => 'Satu unit sound system.',
            'kapasitas' => '100 orang',
            'jenis' => CatalogItemType::Satuan->value,
            'harga' => 3_000_000,
            'ketersediaan' => CatalogAvailability::Tersedia->value,
            'category_id' => '',
            'new_category' => '',
            'vendor_id' => '',
            'packages' => [],
        ], $overrides);
    }

    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }
}
