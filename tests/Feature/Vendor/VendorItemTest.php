<?php

namespace Tests\Feature\Vendor;

use App\Enums\AccountStatus;
use App\Enums\CatalogAvailability;
use App\Enums\CatalogItemType;
use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\CatalogCategory;
use App\Models\CatalogItem;
use App\Models\Media;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The vendor's own catalogue items (`/vendor/items`).
 *
 * The catalogue is vendor-owned (owner decision 2026-11-09): a vendor files
 * the items it supplies and edits its own rows. Isolation is the point — a
 * vendor never sees, edits or deactivates another vendor's item, and the
 * supplier is forced server-side so a crafted payload cannot reassign it.
 */
class VendorItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_vendor_creates_a_single_item_live(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);

        $response = $this->actingAs($account)->post(route('vendor.items.create'), $this->payload());

        $response->assertRedirect(route('vendor.items.index'));

        $item = CatalogItem::query()->where('nama', 'Tenda Dekorasi Anggun')->sole();

        // The supplier is the signed-in vendor, not the payload.
        $this->assertSame($vendor->id, $item->vendor_id);
        $this->assertSame($account->id, $item->penulis_id);
        // A vendor-created item goes live at once: approved, no human
        // approver, and stamped as approved now.
        $this->assertSame(KontenStatus::Disetujui, $item->status);
        $this->assertNull($item->disetujui_oleh);
        $this->assertNotNull($item->disetujui_pada);
        // A single item prices through its own figure and carries no package.
        $this->assertSame(CatalogItemType::Satuan, $item->jenis);
        $this->assertTrue($item->isSingle());
        $this->assertSame(2_500_000, $item->harga);
        $this->assertSame(0, $item->packages()->count());
        $this->assertNotNull($item->slug);

        $log = AuditLog::query()->where('entity', 'konten')->sole();
        $this->assertSame('buat', $log->action);
        $this->assertSame($account->id, $log->actor_id);
        $this->assertSame($item->id, $log->entity_id);
        $this->assertSame('Tenda Dekorasi Anggun', $log->after_value['nama']);
        $this->assertSame('disetujui', $log->after_value['status']);
    }

    public function test_a_vendor_creates_a_package_item_with_two_tiers(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);

        $response = $this->actingAs($account)->post(route('vendor.items.create'), $this->payload([
            'jenis' => CatalogItemType::Paket->value,
            'harga' => null,
            'packages' => [
                ['tier' => '4×6', 'harga' => 1_000_000],
                ['tier' => '6×8', 'harga' => 2_000_000],
            ],
        ]));

        $response->assertRedirect(route('vendor.items.index'));

        $item = CatalogItem::query()->where('nama', 'Tenda Dekorasi Anggun')->sole();

        $this->assertTrue($item->isPackage());
        // A package item prices through its tiers, never through `harga`.
        $this->assertNull($item->harga);
        $this->assertSame(2, $item->packages()->count());
        $this->assertSame(
            ['4×6', '6×8'],
            $item->packages()->orderBy('id')->pluck('tier')->all(),
        );
        $this->assertSame(1_000_000, $item->hargaTerendah());
    }

    public function test_a_new_category_name_is_created_and_the_item_is_filed_under_it(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);

        $this->actingAs($account)->post(route('vendor.items.create'), $this->payload([
            'new_category' => 'Sound System',
        ]))->assertRedirect(route('vendor.items.index'));

        $category = CatalogCategory::query()->where('nama', 'Sound System')->sole();

        // The category is created active, an ordinary slug from the name, and
        // names the actor as its creator.
        $this->assertTrue($category->aktif);
        $this->assertSame('sound-system', $category->slug);
        $this->assertSame($account->id, $category->created_by_id);

        $item = CatalogItem::query()->where('nama', 'Tenda Dekorasi Anggun')->sole();
        $this->assertSame($category->id, $item->category_id);
    }

    public function test_a_taken_slug_is_uniquified(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);

        CatalogCategory::factory()->create(['nama' => 'Sound System', 'slug' => 'sound-system']);

        $this->actingAs($account)->post(route('vendor.items.create'), $this->payload([
            'new_category' => 'Sound System',
        ]))->assertRedirect(route('vendor.items.index'));

        $this->assertDatabaseHas('catalog_categories', ['nama' => 'Sound System', 'slug' => 'sound-system-2']);
    }

    public function test_a_vendor_cannot_set_the_vendor_id_through_the_payload(): void
    {
        $mine = $this->vendor('CV Anggun Dekorasi');
        $other = $this->vendor('PT Panggung Jaya');
        $account = $this->account($mine);

        $this->actingAs($account)->post(route('vendor.items.create'), $this->payload([
            // A crafted payload naming another vendor is ignored: the
            // supplier is forced from the signed-in vendor's record.
            'vendor_id' => $other->id,
        ]))->assertRedirect(route('vendor.items.index'));

        $item = CatalogItem::query()->where('nama', 'Tenda Dekorasi Anggun')->sole();
        $this->assertSame($mine->id, $item->vendor_id);
    }

    public function test_another_vendor_item_cannot_be_edited_updated_or_deleted(): void
    {
        $vendorA = $this->vendor('CV Anggun Dekorasi');
        $vendorB = $this->vendor('PT Panggung Jaya');
        $accountB = $this->account($vendorB);

        $item = CatalogItem::factory()
            ->ownedBy($vendorA)
            ->single(1_000_000)
            ->create(['nama' => 'Tenda Milik A']);

        // The row is loaded unscoped and then refused as a 404, not a 403:
        // another vendor's item is not a resource of this route at all.
        $this->actingAs($accountB)->get(route('vendor.items.edit', $item))->assertNotFound();
        $this->actingAs($accountB)
            ->post(route('vendor.items.update', $item), $this->payload(['nama' => 'Bajakan']))
            ->assertNotFound();
        $this->actingAs($accountB)->post(route('vendor.items.destroy', $item))->assertNotFound();

        $item->refresh();
        $this->assertSame('Tenda Milik A', $item->nama);
        $this->assertNull($item->deleted_at);
        $this->assertSame(0, AuditLog::query()->where('entity', 'konten')->count());
    }

    public function test_destroy_soft_deletes_the_row_and_writes_an_audit_row(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);

        $item = CatalogItem::factory()
            ->ownedBy($vendor)
            ->single(1_000_000)
            ->create(['nama' => 'Sound System']);

        $this->actingAs($account)->post(route('vendor.items.destroy', $item))
            ->assertRedirect(route('vendor.items.index'));

        // The row is deactivated, never destroyed: it stays in the table with
        // its `deleted_at` set, and the item no longer lists.
        $this->assertSoftDeleted('catalog_items', ['id' => $item->id]);
        $this->assertDatabaseHas('catalog_items', ['id' => $item->id]);

        $log = AuditLog::query()->where('entity', 'konten')->where('action', 'ubah')->sole();
        $this->assertSame($item->id, $log->entity_id);
        $this->assertSame($account->id, $log->actor_id);
        $this->assertSame('Sound System', $log->before_value['nama']);
    }

    public function test_update_writes_an_audit_row_with_the_before_and_after(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);

        $item = CatalogItem::factory()
            ->ownedBy($vendor)
            ->single(1_000_000)
            ->create(['nama' => 'Tenda Lama']);

        $this->actingAs($account)->post(route('vendor.items.update', $item), $this->payload([
            'nama' => 'Tenda Baru',
            'harga' => 3_000_000,
        ]))->assertRedirect(route('vendor.items.index'));

        $item->refresh();
        $this->assertSame('Tenda Baru', $item->nama);
        $this->assertSame(3_000_000, $item->harga);

        $log = AuditLog::query()->where('entity', 'konten')->where('action', 'ubah')->sole();
        $this->assertSame('Tenda Lama', $log->before_value['nama']);
        $this->assertSame('Tenda Baru', $log->after_value['nama']);
        $this->assertSame($account->id, $log->actor_id);
    }

    public function test_the_index_lists_only_this_vendor_s_items(): void
    {
        $vendorA = $this->vendor('CV Anggun Dekorasi');
        $vendorB = $this->vendor('PT Panggung Jaya');
        $accountA = $this->account($vendorA);

        CatalogItem::factory()->ownedBy($vendorA)->single(1_000_000)->create([
            'nama' => 'Tenda A',
            'vendor_id' => $vendorA->id,
        ]);
        CatalogItem::factory()->ownedBy($vendorB)->single(2_000_000)->create([
            'nama' => 'Tenda B',
        ]);

        $response = $this->actingAs($accountA)->get(route('vendor.items.index'));

        $response->assertOk()
            ->assertSee('Tenda A')
            ->assertDontSee('Tenda B');
    }

    public function test_a_non_vendor_account_is_refused_on_every_portal_route(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $item = CatalogItem::factory()->approved()->single(1_000_000)->create();

        $this->actingAs($manager)->get(route('vendor.items.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('vendor.items.create'))->assertForbidden();
        $this->actingAs($manager)->post(route('vendor.items.create'), $this->payload())->assertForbidden();
        $this->actingAs($manager)->get(route('vendor.items.edit', $item))->assertForbidden();
        $this->actingAs($manager)->post(route('vendor.items.update', $item), $this->payload())->assertForbidden();
        $this->actingAs($manager)->post(route('vendor.items.destroy', $item))->assertForbidden();

        $this->assertSame(0, AuditLog::query()->count());
        $this->assertNull($item->refresh()->deleted_at);
    }

    public function test_tabs_filter_items_by_status(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);

        CatalogItem::factory()->ownedBy($vendor)->single(1_000_000)->create([
            'nama' => 'Disetujui Item',
            'status' => KontenStatus::Disetujui,
        ]);
        CatalogItem::factory()->ownedBy($vendor)->single(1_000_000)->create([
            'nama' => 'Menunggu Item',
            'status' => KontenStatus::Menunggu,
        ]);
        CatalogItem::factory()->ownedBy($vendor)->single(1_000_000)->create([
            'nama' => 'Draf Item',
            'status' => KontenStatus::Draf,
        ]);
        CatalogItem::factory()->ownedBy($vendor)->single(1_000_000)->create([
            'nama' => 'Ditolak Item',
            'status' => KontenStatus::Ditolak,
        ]);

        // Konfirmed → Disetujui only.
        $this->actingAs($account)->get(route('vendor.items.index', ['tab' => 'konfirmed']))
            ->assertOk()
            ->assertSee('Disetujui Item')
            ->assertDontSee('Menunggu Item')
            ->assertDontSee('Draf Item')
            ->assertDontSee('Ditolak Item');

        // Pending → Menunggu + Draf.
        $this->actingAs($account)->get(route('vendor.items.index', ['tab' => 'pending']))
            ->assertOk()
            ->assertSee('Menunggu Item')
            ->assertSee('Draf Item')
            ->assertDontSee('Disetujui Item')
            ->assertDontSee('Ditolak Item');

        // Rejected → Ditolak.
        $this->actingAs($account)->get(route('vendor.items.index', ['tab' => 'rejected']))
            ->assertOk()
            ->assertSee('Ditolak Item')
            ->assertDontSee('Disetujui Item')
            ->assertDontSee('Menunggu Item')
            ->assertDontSee('Draf Item');

        // Unknown tab → All.
        $this->actingAs($account)->get(route('vendor.items.index', ['tab' => 'bogus']))
            ->assertOk()
            ->assertSee('Disetujui Item')
            ->assertSee('Menunggu Item')
            ->assertSee('Draf Item')
            ->assertSee('Ditolak Item');
    }

    public function test_search_matches_name_category_and_description(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);
        $category = CatalogCategory::factory()->create(['nama' => 'Kursi Sofa']);

        CatalogItem::factory()->ownedBy($vendor)->single(1_000_000)->create([
            'nama' => 'Unik Nama Tenda',
        ]);
        CatalogItem::factory()->ownedBy($vendor)->single(1_000_000)->create([
            'nama' => 'Meja Lipat',
            'deskripsi' => 'Bahan aluminium ringan dan desainnya unik.',
        ]);
        CatalogItem::factory()->ownedBy($vendor)->inCategory($category)->single(1_000_000)->create([
            'nama' => 'Sofa Panjang',
        ]);

        // Matches the name.
        $this->actingAs($account)->get(route('vendor.items.index', ['cari' => 'Tenda']))
            ->assertOk()
            ->assertSee('Unik Nama Tenda')
            ->assertDontSee('Meja Lipat')
            ->assertDontSee('Sofa Panjang');

        // Matches the description.
        $this->actingAs($account)->get(route('vendor.items.index', ['cari' => 'aluminium']))
            ->assertOk()
            ->assertSee('Meja Lipat')
            ->assertDontSee('Unik Nama Tenda')
            ->assertDontSee('Sofa Panjang');

        // Matches the category name.
        $this->actingAs($account)->get(route('vendor.items.index', ['cari' => 'Kursi']))
            ->assertOk()
            ->assertSee('Sofa Panjang')
            ->assertDontSee('Unik Nama Tenda')
            ->assertDontSee('Meja Lipat');
    }

    public function test_search_composes_with_the_tab_filter(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);

        CatalogItem::factory()->ownedBy($vendor)->single(1_000_000)->create([
            'nama' => 'Tenda Disetujui',
            'status' => KontenStatus::Disetujui,
        ]);
        CatalogItem::factory()->ownedBy($vendor)->single(1_000_000)->create([
            'nama' => 'Tenda Menunggu',
            'status' => KontenStatus::Menunggu,
        ]);

        $this->actingAs($account)->get(route('vendor.items.index', [
            'tab' => 'pending',
            'cari' => 'Tenda',
        ]))->assertOk()
            ->assertSee('Tenda Menunggu')
            ->assertDontSee('Tenda Disetujui');
    }

    public function test_the_empty_state_distinguishes_no_items_from_no_search_results(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);

        $plain = (string) $this->actingAs($account)->get(route('vendor.items.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Belum ada item.', $plain);
        $this->assertStringNotContainsString('Tidak ada hasil untuk pencarian.', $plain);

        $searched = (string) $this->actingAs($account)->get(route('vendor.items.index', ['cari' => 'tidak-ada']))->assertOk()->getContent();
        $this->assertStringContainsString('Tidak ada hasil untuk pencarian.', $searched);
        $this->assertStringNotContainsString('Belum ada item.', $searched);
    }

    public function test_a_vendor_uploads_an_image_to_the_item(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);
        $file = UploadedFile::fake()->image('tenda.jpg');

        $this->actingAs($account)->post(route('vendor.items.create'), $this->payload() + ['gambar' => $file])
            ->assertRedirect(route('vendor.items.index'));

        $item = CatalogItem::query()->where('nama', 'Tenda Dekorasi Anggun')->sole();
        $media = Media::query()->findOrFail($item->media_id);

        $this->assertSame($item->media_id, $media->id);
        $this->assertSame('gambar', $media->jenis->value);
        $this->assertSame('katalog', $media->folder->value);
        $this->assertSame('media', $media->disk);
        $this->assertSame($account->id, $media->diunggah_oleh);
        $this->assertSame('tenda.jpg', $media->nama);
        $this->assertFalse($media->label_contoh);
        $this->assertSame('Tenda Dekorasi Anggun', $media->alt_text);

        Storage::disk('media')->assertExists($media->path);
    }

    public function test_replacing_the_image_swaps_media_and_removes_the_old_row(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);

        $old = Media::factory()->create();
        $item = CatalogItem::factory()->ownedBy($vendor)->single(1_000_000)->create([
            'nama' => 'Tenda Lama',
            'media_id' => $old->id,
        ]);

        $file = UploadedFile::fake()->image('tenda-baru.jpg');

        $this->actingAs($account)->post(route('vendor.items.update', $item), $this->payload(['nama' => 'Tenda Baru']) + ['gambar' => $file])
            ->assertRedirect(route('vendor.items.index'));

        $item->refresh();
        $new = Media::query()->findOrFail($item->media_id);

        $this->assertNotSame($old->id, $new->id);
        $this->assertSame($item->media_id, $new->id);
        $this->assertSoftDeleted('media', ['id' => $old->id]);
    }

    public function test_a_non_image_upload_is_refused(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);
        $file = UploadedFile::fake()->create('dokumen.pdf', 100);

        $this->actingAs($account)->post(route('vendor.items.create'), $this->payload() + ['gambar' => $file])
            ->assertSessionHasErrors('gambar');

        $this->assertSame(0, Media::query()->count());
    }

    public function test_the_listing_shows_description_and_image_or_placeholder(): void
    {
        $vendor = $this->vendor();
        $account = $this->account($vendor);

        $media = Media::factory()->create(['alt_text' => 'Foto tenda']);
        CatalogItem::factory()->ownedBy($vendor)->single(1_000_000)->create([
            'nama' => 'Tenda Dengan Foto',
            'deskripsi' => 'Tenda lengkap dengan dekorasi bunga.',
            'media_id' => $media->id,
        ]);
        CatalogItem::factory()->ownedBy($vendor)->single(1_000_000)->create([
            'nama' => 'Tenda Tanpa Foto',
            'deskripsi' => null,
        ]);

        $this->actingAs($account)->get(route('vendor.items.index'))
            ->assertOk()
            ->assertSee('Tenda lengkap dengan dekorasi bunga.')
            ->assertSee('Foto tenda')
            ->assertSee('Tanpa gambar');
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
            'nama' => 'Tenda Dekorasi Anggun',
            'deskripsi' => 'Tenda lengkap dengan dekorasi.',
            'kapasitas' => '50 orang',
            'jenis' => CatalogItemType::Satuan->value,
            'harga' => 2_500_000,
            'ketersediaan' => CatalogAvailability::Tersedia->value,
            'category_id' => '',
            'new_category' => '',
            'packages' => [],
        ], $overrides);
    }

    private function vendor(string $name = 'CV Anggun Dekorasi'): Vendor
    {
        return Vendor::factory()->create(['nama_vendor' => $name]);
    }

    private function account(Vendor $vendor): User
    {
        return User::factory()->create([
            'peran' => Role::Vendor,
            'vendor_id' => $vendor->id,
            'status' => AccountStatus::Aktif,
        ]);
    }
}
