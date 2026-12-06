<?php

namespace Database\Factories;

use App\Enums\CatalogAvailability;
use App\Enums\CatalogItemType;
use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\CatalogCategory;
use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CatalogItem>
 */
class CatalogItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A drafted catalogue item, written by a Marketing staffer: the state
     * every proposal starts in.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->words(2, true),
            // Three random words plus a random suffix: faker's unique()
            // state deduplicates the raw words, never their slug, so two
            // items that slug alike would break the unique index.
            'slug' => Str::slug(fake()->words(3, true)).'-'.Str::lower(Str::random(6)),
            'deskripsi' => fake()->sentence(),
            'kapasitas' => fake()->words(3, true),
            'ketersediaan' => CatalogAvailability::Tersedia,
            // The default is a package item: the state every existing test
            // and every tent the business owns is in.
            'jenis' => CatalogItemType::Paket,
            'vendor_id' => null,
            'category_id' => null,
            'harga' => null,
            'media_id' => null,
            'urutan' => 0,
            'status' => KontenStatus::Draf,
            'penulis_id' => fn (): int => User::factory()->create([
                'peran' => Role::Staff,
                'sub_kelas_staff' => StaffSubclass::Marketing,
            ])->id,
            'disetujui_oleh' => null,
            'disetujui_pada' => null,
            'catatan_penolakan' => null,
        ];
    }

    /**
     * The three sizes the catalogue card lists.
     *
     * The card shows sizes (4×6, 6×8, 10×20), so the default row carries
     * them — one package per size, because the schema refuses two packages
     * of one size.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (CatalogItem $item): void {
            foreach (['4×6', '6×8', '10×20'] as $i => $tier) {
                CatalogPackage::factory()->create([
                    'catalog_item_id' => $item->id,
                    'tier' => $tier,
                    'harga' => 1_500_000 * ($i + 1),
                ]);
            }
        });
    }

    /**
     * A row waiting for the Owner's approval.
     */
    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => KontenStatus::Menunggu]);
    }

    /**
     * An approved row — the one the public pages may show.
     */
    public function approved(): static
    {
        return $this->state(fn (): array => ['status' => KontenStatus::Disetujui]);
    }

    /**
     * An item without its three tiers — the row before the packages are
     * proposed.
     */
    public function withoutPackages(): static
    {
        return $this->afterCreating(function (CatalogItem $item): void {
            $item->packages()->delete();
        });
    }

    /**
     * A single item — one thing at one price, ordered a la carte.
     *
     * The default state's packages are removed: a single item prices through
     * its own `harga`, and tiers left behind would price it a second way.
     */
    public function single(int $harga = 2_500_000): static
    {
        return $this->state(fn (): array => [
            'jenis' => CatalogItemType::Satuan,
            'harga' => $harga,
        ])->afterCreating(function (CatalogItem $item): void {
            $item->packages()->delete();
        });
    }

    /**
     * An item supplied by a vendor — the vendor-owned catalogue's state.
     */
    public function ownedBy(Vendor $vendor): static
    {
        return $this->state(fn (): array => ['vendor_id' => $vendor->id]);
    }

    /**
     * An item filed under a category — the tab the catalogue shows it in.
     */
    public function inCategory(CatalogCategory $category): static
    {
        return $this->state(fn (): array => ['category_id' => $category->id]);
    }
}
