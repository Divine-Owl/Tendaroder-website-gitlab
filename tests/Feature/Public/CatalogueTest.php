<?php

namespace Tests\Feature\Public;

use App\Enums\KontenStatus;
use App\Models\CatalogCategory;
use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The catalogue — the spec plates of `concept/pages/catalogue.md`.
 *
 * The page reads approved items only, and an item reads as a plate: its
 * photo, its capacity, its three tiers with right-aligned tabular prices,
 * and one "Pesan" link. The category tab bar (owner decision 2026-11-09) files
 * the plates and names the vendor each one comes from; this file locks the
 * tabs, the filter, the vendor line, the single/package prices and the empty
 * state the specification states.
 */
class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_shows_the_three_tiers_with_tabular_prices(): void
    {
        $item = CatalogItem::factory()->approved()->withoutPackages()->create([
            'nama' => 'Tenda Bazar',
            'kapasitas' => '200 orang',
        ]);

        CatalogPackage::factory()->create([
            'catalog_item_id' => $item->id,
            'tier' => '4×6',
            'harga' => 1_500_000,
        ]);
        CatalogPackage::factory()->create([
            'catalog_item_id' => $item->id,
            'tier' => '6×8',
            'harga' => 2_500_000,
        ]);
        CatalogPackage::factory()->create([
            'catalog_item_id' => $item->id,
            'tier' => '10×20',
            'harga' => 4_000_000,
        ]);

        $response = $this->get('/catalogue');

        $response->assertOk();

        $html = (string) $response->getContent();

        foreach (['4×6', '6×8', '10×20'] as $tier) {
            $this->assertTrue(str_contains($html, $tier), 'The size '.$tier.' is missing.');
        }

        foreach (['Rp1.500.000', 'Rp2.500.000', 'Rp4.000.000'] as $price) {
            $this->assertTrue(str_contains($html, $price), 'The price '.$price.' is missing.');
        }

        $this->assertTrue(str_contains($html, 'tabular-nums'));
        $this->assertTrue(str_contains($html, 'Tenda Bazar'));
        $this->assertTrue(str_contains($html, '200 orang'));

        // The availability chip carries its text: colour is never the only
        // signal.
        $this->assertTrue(str_contains($html, 'Tersedia'));
    }

    #[Test]
    public function it_says_so_when_the_catalogue_is_empty(): void
    {
        $response = $this->get('/catalogue');

        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertTrue(str_contains($html, 'Belum ada item'));
    }

    #[Test]
    public function it_says_so_when_a_category_is_empty(): void
    {
        CatalogCategory::factory()->create([
            'nama' => 'Zona Kreatif',
            'slug' => 'zona-kreatif',
        ]);

        $response = $this->get('/catalogue?kategori=zona-kreatif');

        $response->assertOk();

        // The empty state is a real sentence naming the chosen tab, not a
        // blank grid.
        $this->assertTrue(str_contains((string) $response->getContent(), 'Belum ada item di kategori ini.'));
    }

    #[Test]
    public function it_leaves_an_unapproved_item_out(): void
    {
        CatalogItem::factory()->state([
            'status' => KontenStatus::Menunggu,
            'nama' => 'Item yang menunggu persetujuan',
        ])->create();

        $response = $this->get('/catalogue');

        $response->assertOk();
        $this->assertFalse(str_contains((string) $response->getContent(), 'Item yang menunggu persetujuan'));
    }

    #[Test]
    public function it_leaves_a_pending_item_out_of_its_category(): void
    {
        $category = CatalogCategory::factory()->create([
            'nama' => 'Zona Kreatif',
            'slug' => 'zona-kreatif',
        ]);

        CatalogItem::factory()
            ->state(['status' => KontenStatus::Menunggu, 'nama' => 'Item kategori tertunda'])
            ->inCategory($category)
            ->create();

        $html = (string) $this->get('/catalogue?kategori=zona-kreatif')->getContent();

        $this->assertFalse(str_contains($html, 'Item kategori tertunda'));
    }

    #[Test]
    public function it_lists_only_active_categories_in_urutan_order(): void
    {
        CatalogCategory::factory()->create(['nama' => 'Zona Kreatif', 'urutan' => 1, 'slug' => 'zona-kreatif']);
        CatalogCategory::factory()->create(['nama' => 'Alat Berat', 'urutan' => 2, 'slug' => 'alat-berat']);
        CatalogCategory::factory()->nonaktif()->create(['nama' => 'Arsip Lama', 'urutan' => 0, 'slug' => 'arsip-lama']);

        $html = (string) $this->get('/catalogue')->getContent();

        $this->assertTrue(str_contains($html, 'Semua'), 'The "Semua" tab is always offered.');
        $this->assertTrue(str_contains($html, 'Zona Kreatif'));
        $this->assertTrue(str_contains($html, 'Alat Berat'));
        $this->assertFalse(str_contains($html, 'Arsip Lama'), 'A retired category must not be offered as a tab.');

        // urutan 1 comes before urutan 2.
        $this->assertTrue(
            strpos($html, 'Zona Kreatif') < strpos($html, 'Alat Berat'),
            'The tabs must follow urutan then nama.',
        );
    }

    #[Test]
    public function it_shows_every_approved_item_when_no_tab_is_chosen(): void
    {
        CatalogItem::factory()->approved()->create(['nama' => 'Item Panggung']);
        CatalogItem::factory()->approved()->create(['nama' => 'Item Bazar']);

        $html = (string) $this->get('/catalogue')->getContent();

        $this->assertTrue(str_contains($html, 'Item Panggung'));
        $this->assertTrue(str_contains($html, 'Item Bazar'));

        // "Semua" is the default and carries the active state.
        $this->assertMatchesRegularExpression(
            '/data-fragment-target="#catalogue-grid"\s+aria-current="page"/',
            $html,
        );
    }

    #[Test]
    public function it_narrows_the_grid_to_the_chosen_category(): void
    {
        $category = CatalogCategory::factory()->create([
            'nama' => 'Zona Kreatif',
            'slug' => 'zona-kreatif',
        ]);

        CatalogItem::factory()->approved()->inCategory($category)->create(['nama' => 'Item Di Kategori']);
        CatalogItem::factory()->approved()->create(['nama' => 'Item Di Luar Kategori']);

        $html = (string) $this->get('/catalogue?kategori=zona-kreatif')->getContent();

        $this->assertTrue(str_contains($html, 'Item Di Kategori'));
        $this->assertFalse(str_contains($html, 'Item Di Luar Kategori'));

        // The chosen category — not "Semua" — carries `aria-current="page"`.
        $this->assertMatchesRegularExpression(
            '/kategori=zona-kreatif"[^>]*data-fragment-target="#catalogue-grid"\s+aria-current="page"/',
            $html,
        );
    }

    #[Test]
    public function it_falls_back_to_all_for_a_retired_or_unknown_slug(): void
    {
        CatalogCategory::factory()->nonaktif()->create([
            'nama' => 'Arsip Lama',
            'slug' => 'arsip-lama',
        ]);

        CatalogItem::factory()->approved()->create(['nama' => 'Item Terlihat']);

        // A retired tab and a slug that never existed alike fall back to
        // "Semua" rather than 404.
        foreach (['arsip-lama', 'tidak-ada'] as $slug) {
            $response = $this->get('/catalogue?kategori='.$slug);

            $response->assertOk();

            $html = (string) $response->getContent();

            $this->assertTrue(str_contains($html, 'Item Terlihat'), 'The fallback must show every item (slug: '.$slug.').');
            $this->assertMatchesRegularExpression(
                '/data-fragment-target="#catalogue-grid"\s+aria-current="page"/',
                $html,
            );
        }
    }

    #[Test]
    public function it_names_the_vendor_on_a_vendor_owned_card(): void
    {
        $vendor = Vendor::factory()->create(['nama_vendor' => 'CV Cahaya Tenda']);

        CatalogItem::factory()->approved()->ownedBy($vendor)->create(['nama' => 'Item Vendor']);

        $html = (string) $this->get('/catalogue')->getContent();

        $this->assertTrue(str_contains($html, 'Item Vendor'));
        $this->assertTrue(str_contains($html, 'CV Cahaya Tenda'), 'The card must name the vendor it comes from.');
    }

    #[Test]
    public function it_shows_no_vendor_line_on_a_company_owned_card(): void
    {
        // The vendor exists, but this item does not come from it.
        Vendor::factory()->create(['nama_vendor' => 'CV Cahaya Tenda']);

        CatalogItem::factory()->approved()->create(['nama' => 'Item Perusahaan']);

        $html = (string) $this->get('/catalogue')->getContent();

        $this->assertTrue(str_contains($html, 'Item Perusahaan'));
        $this->assertFalse(str_contains($html, 'CV Cahaya Tenda'));
        $this->assertFalse(str_contains($html, 'Vendor —'), 'A company-owned card must carry no vendor line.');
    }

    #[Test]
    public function it_prices_a_single_item_with_no_size_list(): void
    {
        $item = CatalogItem::factory()->approved()->single(2_500_000)->create(['nama' => 'Sound System']);

        $html = (string) $this->get('/catalogue')->getContent();

        $this->assertTrue(str_contains($html, 'Rp2.500.000'), 'A single item renders its own price.');
        $this->assertTrue(str_contains($html, 'tabular-nums'));
        $this->assertFalse(str_contains($html, '4×6'), 'A single item carries no size list.');

        // "Pesan" still points at the booking form for this item.
        $this->assertTrue(str_contains($html, route('booking', ['item' => $item->slug])));
    }

    #[Test]
    public function it_returns_the_same_grid_as_a_json_fragment(): void
    {
        // The in-place swap reads the JSON fragment, so it must carry the same
        // filtered, vendor-named data the full page does.
        $category = CatalogCategory::factory()->create(['nama' => 'Zona Kreatif', 'slug' => 'zona-kreatif']);
        $vendor = Vendor::factory()->create(['nama_vendor' => 'CV Cahaya Tenda']);

        CatalogItem::factory()->approved()->ownedBy($vendor)->inCategory($category)->create(['nama' => 'Item Di Kategori']);
        CatalogItem::factory()->approved()->create(['nama' => 'Item Di Luar Kategori']);

        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson('/catalogue?kategori=zona-kreatif');

        $response->assertOk();

        $html = $response->json('html');

        $this->assertIsString($html);
        $this->assertTrue(str_contains($html, 'Item Di Kategori'));
        $this->assertTrue(str_contains($html, 'CV Cahaya Tenda'));
        $this->assertFalse(str_contains($html, 'Item Di Luar Kategori'));
    }

    #[Test]
    public function it_lists_a_package_items_tiers(): void
    {
        // The default factory state is a package item with its three sizes.
        CatalogItem::factory()->approved()->create(['nama' => 'Tenda Paket']);

        $html = (string) $this->get('/catalogue')->getContent();

        foreach (['4×6', '6×8', '10×20'] as $tier) {
            $this->assertTrue(str_contains($html, $tier), 'The package tier '.$tier.' is missing.');
        }
    }
}
