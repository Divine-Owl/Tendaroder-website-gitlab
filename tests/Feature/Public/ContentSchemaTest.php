<?php

namespace Tests\Feature\Public;

use App\Enums\JenisAcara;
use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\GalleryAlbumMedia;
use App\Models\Media;
use App\Models\Model;
use App\Models\Promotion;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\MediaUsage;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The public content tables (Task 29) — the catalogue, the gallery, the
 * promotions and the testimonials.
 *
 * The tables are the public pages' foundation: an item with its three
 * packages, an album with its frames, a promotion with its period and a
 * testimonial with its quote. This file locks their shape, their
 * relationships and the two rules a public row may not break — the duplicate
 * slug and the duplicate tier — and it pins the governance the Owner's queue
 * reads: one status column, and a `status` a crafted payload cannot set.
 */
class ContentSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The content tables this phase adds.
     *
     * @var list<string>
     */
    private const CONTENT_TABLES = [
        'catalog_items',
        'catalog_packages',
        'gallery_albums',
        'gallery_album_media',
        'promotions',
        'testimonials',
    ];

    /**
     * The four governed models — the ones that carry a status column.
     *
     * @var list<class-string<Model>>
     */
    private const GOVERNED_MODELS = [
        CatalogItem::class,
        GalleryAlbum::class,
        Promotion::class,
        Testimonial::class,
    ];

    public function test_every_content_migration_applies_and_rolls_back(): void
    {
        foreach (self::CONTENT_TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "{$table} must exist after migrate");
        }

        try {
            // Roll back through every migration that sits above the content
            // tables, then the content tables themselves. The content tables
            // are #16–#22 of the current 38 migrations, so clearing the whole
            // span takes 23 steps back.
            $this->artisan('migrate:rollback', ['--step' => 23]);

            foreach (self::CONTENT_TABLES as $table) {
                $this->assertFalse(Schema::hasTable($table), "{$table} must be gone after the rollback");
            }
        } finally {
            // The schema the rest of the suite stands on is put back.
            $this->artisan('migrate');
        }

        foreach (self::CONTENT_TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "{$table} must be back after the restore");
        }
    }

    public function test_the_factories_create_valid_rows(): void
    {
        $item = CatalogItem::factory()->create();
        $package = CatalogPackage::factory()->create();
        $album = GalleryAlbum::factory()->create();
        $frame = GalleryAlbumMedia::factory()->create();
        $promotion = Promotion::factory()->create();
        $testimonial = Testimonial::factory()->create();

        $this->assertTrue($item->exists);
        $this->assertTrue($package->exists);
        $this->assertTrue($album->exists);
        $this->assertTrue($frame->exists);
        $this->assertTrue($promotion->exists);
        $this->assertTrue($testimonial->exists);

        // A proposed row starts as a draft written by a Marketing staffer —
        // the two facts the proposal flow reads.
        $this->assertSame(KontenStatus::Draf, $item->status);
        $this->assertSame(Role::Staff, $item->author->peran);
        $this->assertSame(StaffSubclass::Marketing, $item->author->sub_kelas_staff);

        // The label lives in the enum, never in the view.
        $this->assertSame(['id' => 'Tersedia', 'en' => 'Available'], $item->ketersediaan->label());
        $this->assertSame('4×6', $package->tier);

        // The states the later tasks ask for.
        $this->assertSame(KontenStatus::Menunggu, CatalogItem::factory()->pending()->create()->status);
        $this->assertSame(KontenStatus::Disetujui, CatalogItem::factory()->approved()->create()->status);
        $this->assertCount(0, CatalogItem::factory()->withoutPackages()->create()->packages);

        $this->assertSame('4×6', CatalogPackage::factory()->size('4×6', 1_500_000)->create()->tier);
        $this->assertSame('6×8', CatalogPackage::factory()->size('6×8', 2_500_000)->create()->tier);
        $this->assertSame('10×20', CatalogPackage::factory()->size('10×20', 4_000_000)->create()->tier);

        $this->assertTrue(GalleryAlbum::factory()->recorded()->create()->event->exists);
        $this->assertNull(GalleryAlbum::factory()->standalone()->create()->event_id);
        $this->assertSame(KontenStatus::Menunggu, GalleryAlbum::factory()->create()->status);
    }

    public function test_the_event_type_vocabulary_is_the_specifications_seventeen(): void
    {
        $this->assertCount(17, JenisAcara::cases());

        // The stored value is a key, because the wording travels in a URL
        // filter.
        $this->assertSame('pernikahan_lamaran', JenisAcara::PernikahanLamaran->value);
        $this->assertSame(['id' => 'Pernikahan/Lamaran', 'en' => 'Wedding/Engagement'], JenisAcara::PernikahanLamaran->label());

        $this->assertSame('acara_keagamaan', JenisAcara::AcaraKeagamaan->value);
        $this->assertSame(
            ['id' => 'Acara Keagamaan (Pengajian/Tarawih/Buka Puasa)', 'en' => 'Religious Event (Study Circle/Tarawih/iftar)'],
            JenisAcara::AcaraKeagamaan->label(),
        );

        // Every type carries both languages.
        foreach (JenisAcara::cases() as $case) {
            $this->assertNotSame('', $case->label()['id']);
            $this->assertNotSame('', $case->label()['en']);
        }
    }

    public function test_the_album_frames_keep_the_plate_order_and_resolve(): void
    {
        $album = GalleryAlbum::factory()->create();
        $media = Media::factory()->create();
        $cover = Media::factory()->create();

        $second = GalleryAlbumMedia::factory()->create([
            'gallery_album_id' => $album->id,
            'media_id' => $media->id,
            'urutan' => 2,
        ]);

        $first = GalleryAlbumMedia::factory()->create([
            'gallery_album_id' => $album->id,
            'media_id' => $cover->id,
            'urutan' => 0,
        ]);

        // The plate shows the frames in their order, not in their id order.
        $this->assertSame([$first->id, $second->id], $album->frames->pluck('id')->all());

        $this->assertTrue($first->album->is($album));
        $this->assertTrue($first->media->is($cover));
        $this->assertTrue($second->media->is($media));
    }

    public function test_the_catalogue_relationships_resolve(): void
    {
        $item = CatalogItem::factory()->withoutPackages()->create();

        $basic = CatalogPackage::factory()->size('4×6', 1_500_000)->for($item, 'item')->create();
        $standard = CatalogPackage::factory()->size('6×8', 2_500_000)->for($item, 'item')->create();
        $premium = CatalogPackage::factory()->size('10×20', 4_000_000)->for($item, 'item')->create();

        $this->assertCount(3, $item->packages);
        $this->assertTrue($item->packages->contains($basic));
        $this->assertTrue($basic->item->is($item));
        $this->assertTrue($standard->item->is($item));
        $this->assertTrue($premium->item->is($item));

        // The sizes are the three the catalogue names.
        $this->assertEqualsCanonicalizing(
            ['4×6', '6×8', '10×20'],
            $item->packages->pluck('tier')->all(),
        );
    }

    public function test_the_catalogue_item_reports_its_cheapest_package(): void
    {
        $item = CatalogItem::factory()->withoutPackages()->create();

        $this->assertNull($item->hargaTerendah(), 'An item without a package has no price.');

        CatalogPackage::factory()->size('10×20', 4_000_000)->for($item, 'item')->create();
        CatalogPackage::factory()->size('4×6', 1_500_000)->for($item, 'item')->create();
        CatalogPackage::factory()->size('6×8', 2_500_000)->for($item, 'item')->create();

        // The relation was read before the tiers were added, so it is read
        // again — the helper reads the item's packages, not a snapshot.
        $item->load('packages');

        $this->assertSame(1_500_000, $item->hargaTerendah());
    }

    public function test_a_catalogue_item_refuses_a_duplicate_slug(): void
    {
        CatalogItem::factory()->create(['slug' => 'tenda-bazar']);

        $this->expectException(QueryException::class);

        CatalogItem::factory()->create(['slug' => 'tenda-bazar']);
    }

    public function test_a_catalogue_item_refuses_two_packages_of_one_tier(): void
    {
        $item = CatalogItem::factory()->withoutPackages()->create();

        CatalogPackage::factory()->size('4×6', 1_500_000)->for($item, 'item')->create();

        $this->expectException(QueryException::class);

        CatalogPackage::factory()->size('4×6', 1_500_000)->for($item, 'item')->create();
    }

    public function test_an_album_reads_the_recorded_event_before_its_own_columns(): void
    {
        $event = Event::factory()->create([
            'nama_event' => 'Pameranprocal',
            'tanggal_event' => '2026-05-01',
            'lokasi' => 'Bandung',
        ]);

        // The album's own columns say something else. The recorded event wins.
        $album = GalleryAlbum::factory()->recorded()->create([
            'event_id' => $event->id,
            'nama_acara' => 'Nama yang diketik',
            'jenis_acara' => JenisAcara::Bazaar,
            'tanggal_acara' => '2020-01-01',
            'lokasi' => 'Jakarta',
        ]);

        $this->assertSame('Pameranprocal', $album->namaTampil());
        $this->assertSame('Bandung', $album->lokasiTampil());
        $this->assertSame('2026-05-01', $album->tanggalTampil()->toDateString());

        // The recorded event carries no type — the Event table has no such
        // column — so the album's own type is the answer.
        $this->assertSame(JenisAcara::Bazaar, $album->jenisTampil());
    }

    public function test_a_stand_alone_album_reads_its_own_columns(): void
    {
        $album = GalleryAlbum::factory()->standalone()->create([
            'nama_acara' => 'Bazar Malam',
            'jenis_acara' => JenisAcara::Bazaar,
            'tanggal_acara' => '2020-01-01',
            'lokasi' => 'Jakarta',
        ]);

        $this->assertNull($album->event_id);
        $this->assertSame('Bazar Malam', $album->namaTampil());
        $this->assertSame('Jakarta', $album->lokasiTampil());
        $this->assertSame('2020-01-01', $album->tanggalTampil()->toDateString());
        $this->assertSame(JenisAcara::Bazaar, $album->jenisTampil());
    }

    public function test_an_album_refuses_the_same_media_twice(): void
    {
        $album = GalleryAlbum::factory()->create();
        $media = Media::factory()->create();

        GalleryAlbumMedia::factory()->create([
            'gallery_album_id' => $album->id,
            'media_id' => $media->id,
        ]);

        $this->expectException(QueryException::class);

        GalleryAlbumMedia::factory()->create([
            'gallery_album_id' => $album->id,
            'media_id' => $media->id,
        ]);
    }

    public function test_the_promotion_active_scope_follows_the_end_date(): void
    {
        $ended = Promotion::factory()->ended()->create();
        $active = Promotion::factory()->active()->create();
        $boundary = Promotion::factory()->create([
            'mulai' => today()->subDays(3)->toDateString(),
            'selesai' => today()->toDateString(),
        ]);

        $this->assertFalse($ended->isActive());
        $this->assertTrue($active->isActive());
        $this->assertTrue($boundary->isActive(), 'The last day of the period still counts as active.');

        $activeIds = Promotion::query()->active()->pluck('id')->all();
        $this->assertContains($active->id, $activeIds);
        $this->assertContains($boundary->id, $activeIds);
        $this->assertNotContains($ended->id, $activeIds);

        $endedIds = Promotion::query()->berakhir()->pluck('id')->all();
        $this->assertContains($ended->id, $endedIds);
        $this->assertNotContains($active->id, $endedIds);
        $this->assertNotContains($boundary->id, $endedIds);
    }

    public function test_the_disetujui_scope_admits_only_approved_rows(): void
    {
        $owner = User::factory()->create();

        foreach (self::GOVERNED_MODELS as $model) {
            $rows = [];

            foreach (KontenStatus::cases() as $status) {
                $rows[$status->value] = $model::factory()->create([
                    'status' => $status,
                    'disetujui_oleh' => $status === KontenStatus::Disetujui ? $owner->id : null,
                ]);
            }

            $approved = $model::query()->disetujui()->pluck('id')->all();

            $this->assertSame(
                [$rows[KontenStatus::Disetujui->value]->id],
                $approved,
                "{$model}::disetujui() must admit the approved row only.",
            );

            $waiting = $model::query()->menunggu()->pluck('id')->all();

            $this->assertSame(
                [$rows[KontenStatus::Menunggu->value]->id],
                $waiting,
                "{$model}::menunggu() must admit the waiting row only.",
            );

            // The row knows its own state, and it knows its approver.
            $this->assertTrue($rows[KontenStatus::Disetujui->value]->isApproved());
            $this->assertFalse($rows[KontenStatus::Disetujui->value]->isPending());
            $this->assertTrue($rows[KontenStatus::Menunggu->value]->isPending());
            $this->assertFalse($rows[KontenStatus::Menunggu->value]->isApproved());
            $this->assertTrue($rows[KontenStatus::Disetujui->value]->approver->is($owner));
        }
    }

    public function test_a_governed_row_cannot_publish_itself(): void
    {
        foreach (self::GOVERNED_MODELS as $model) {
            $instance = new $model;

            foreach (['status', 'disetujui_oleh', 'disetujui_pada', 'catatan_penolakan'] as $column) {
                $this->assertFalse(
                    $instance->isFillable($column),
                    "{$model}::{$column} must not be fillable: a crafted payload may not publish itself.",
                );
            }
        }
    }

    public function test_a_referenced_media_cannot_be_deleted(): void
    {
        Storage::fake('media');

        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        // The catalogue card's photo.
        $cardMedia = Media::factory()->create();
        $item = CatalogItem::factory()->create(['media_id' => $cardMedia->id]);

        $this->assertSame(1, MediaUsage::count($cardMedia));
        $this->assertTrue($item->media->is($cardMedia));

        $response = $this->actingAs($webManager)->post(route('admin.media.destroy', $cardMedia));

        $response->assertRedirect(route('admin.media.delete', $cardMedia));
        $this->assertNotSoftDeleted('media', ['id' => $cardMedia->id]);
        $this->assertSame($cardMedia->id, $item->refresh()->media_id);

        // The album frame's photo.
        $frameMedia = Media::factory()->create();
        $album = GalleryAlbum::factory()->create();
        $frame = GalleryAlbumMedia::factory()->create([
            'gallery_album_id' => $album->id,
            'media_id' => $frameMedia->id,
        ]);

        $this->assertSame(1, MediaUsage::count($frameMedia));

        $response = $this->actingAs($webManager)->post(route('admin.media.destroy', $frameMedia));

        $response->assertRedirect(route('admin.media.delete', $frameMedia));
        $this->assertNotSoftDeleted('media', ['id' => $frameMedia->id]);
        $this->assertSame($frameMedia->id, $frame->refresh()->media_id);

        // A media row nothing points at is deleted.
        $unused = Media::factory()->create();

        $this->assertSame(0, MediaUsage::count($unused));

        $response = $this->actingAs($webManager)->post(route('admin.media.destroy', $unused));

        $response->assertRedirect(route('admin.media.index'));
        $this->assertSoftDeleted('media', ['id' => $unused->id]);
    }
}
