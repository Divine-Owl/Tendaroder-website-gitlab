<?php

namespace Database\Seeders;

use App\Approvals\ApprovalSnapshotRecorder;
use App\Enums\AccountStatus;
use App\Enums\BudgetEventStatus;
use App\Enums\EventStatus;
use App\Enums\JenisAcara;
use App\Enums\KontenStatus;
use App\Enums\PackageTier;
use App\Enums\Role;
use App\Models\BudgetEvent;
use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\KebutuhanEvent;
use App\Models\KontenSitus;
use App\Models\Pengeluaran;
use App\Models\Promotion;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The demo data the preview instance serves: the six accounts and the worked
 * example (Seminar Teknologi: Rp10.000.000 budget, Rp8.500.000 spent, 85%).
 *
 * Run with DB_DATABASE=test_preview_main php artisan db:seed --class=DemoSeeder.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotent: if the owner already exists, the demo is already seeded.
        // The pre-migration email is accepted too, so a database seeded with
        // the old address is not seeded twice.
        if (User::whereIn('email', ['owner@tendaroder.test', 'owner@tendaroderindonesia.my.id'])->exists()) {
            $this->command?->info('Demo data already present; skipping.');

            return;
        }

        DB::transaction(function (): void {
            $this->seedAll();
        });
    }

    private function seedAll(): void
    {
        $owner = User::factory()->create([
            'nama' => 'Ratna Kusuma',
            'email' => 'owner@tendaroderindonesia.my.id',
            'telepon' => '081200000001',
            'password' => Hash::make('owner@tendaroder'),
            'peran' => Role::Owner,
            'status' => AccountStatus::Aktif,
        ]);

        // The principal accounts ship with an initial password that must be
        // replaced at the first sign-in (user decision 2026-11-05). The flag
        // is not fillable: it is set after creation, like the controllers do.
        $owner->harus_ganti_password = true;
        $owner->save();

        $manager = User::factory()->create([
            'nama' => 'Dedi Pratama',
            'email' => 'manager@tendaroderindonesia.my.id',
            'telepon' => '081200000002',
            'password' => Hash::make('manager@tendaroder'),
            'peran' => Role::Manager,
            'status' => AccountStatus::Aktif,
        ]);

        $manager->harus_ganti_password = true;
        $manager->save();

        $webManager = User::factory()->create([
            'nama' => 'Fajar Nugroho',
            'email' => 'developer@tendaroderindonesia.my.id',
            'telepon' => '081200000006',
            'password' => Hash::make('developer@tendaroder'),
            'peran' => Role::WebManager,
            'status' => AccountStatus::Aktif,
        ]);

        $webManager->harus_ganti_password = true;
        $webManager->save();

        // The worked example: Seminar Teknologi with the approved budget.
        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => now()->addDays(14)->toDateString(),
            'lokasi' => 'Jakarta',
            'alamat' => 'Jakarta Convention Center, Jl. Jend. Gatot Subroto, Jakarta Pusat',
            'jam_mulai' => '09:00',
            'deskripsi' => 'Seminar tahunan teknologi informasi.',
            'status_event' => EventStatus::Direncanakan,
            'client_id' => null,
        ]);

        KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Tenda Roder 4x6',
            'jumlah' => 12,
            'harga' => 500_000,
        ]);

        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Maju Jaya',
            'jenis_vendor' => 'Tenda',
            'alamat' => 'Jl. Merdeka 1, Jakarta',
            'kontak' => '081200000010',
            'status_vendor' => 'Aktif',
        ]);

        $budget = BudgetEvent::factory()->create([
            'event_id' => $event->id,
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'status_budget' => BudgetEventStatus::Disetujui,
        ]);

        // A budget approval is recorded as a snapshot (Phase 3's recorder),
        // not as columns on the budget row.
        ApprovalSnapshotRecorder::record(
            $owner,
            'budget',
            $budget->id,
            $budget->toArray(),
        );

        Pengeluaran::factory()->create([
            'budget_event_id' => $budget->id,
            'jumlah' => 8_500_000,
            'keterangan' => 'Sewa tenda 4x6 x12',
        ]);

        // Approved public content: catalogue, a promotion, a testimonial, a
        // gallery album, a service area and a blog article.
        $this->seedCatalogItems();

        Promotion::factory()->active()->state(['status' => KontenStatus::Disetujui])->create([
            'judul' => 'Promo Akhir Tahun',
            'potongan' => '10%',
        ]);

        Testimonial::factory()->count(2)->state(['status' => KontenStatus::Disetujui])->create();

        GalleryAlbum::factory()->standalone()->state(['status' => KontenStatus::Disetujui])->create([
            'nama_acara' => 'Seminar Teknologi',
            'jenis_acara' => JenisAcara::RapatPerusahaan,
        ]);

        KontenSitus::factory()->create([
            'jenis' => 'area',
            'parent_id' => null,
            'slug' => Str::slug('Jabodetabek inti'),
            'judul' => 'Jabodetabek inti',
            'ringkasan' => 'Kelompok wilayah layanan.',
            'isi' => 'Konteks regional layanan tenda.',
            'status' => KontenStatus::Disetujui,
        ]);

        KontenSitus::factory()->create([
            'jenis' => 'area',
            'parent_id' => null,
            'slug' => Str::slug('Jakarta Selatan'),
            'judul' => 'Jakarta Selatan',
            'ringkasan' => 'Ringkasan area layanan.',
            'isi' => 'Layanan tenda untuk acara di Jakarta Selatan.',
            'status' => KontenStatus::Disetujui,
        ]);

        KontenSitus::factory()->artikel()->create([
            'slug' => Str::slug('Panduan memilih tenda'),
            'judul' => 'Panduan memilih tenda',
            'status' => KontenStatus::Disetujui,
        ]);
    }

    /**
     * The three rented tent models, each with its three tiers.
     *
     * Realistic demo offerings for Tenda Roder Indonesia — not lorem words.
     * The prices are illustrative (harga contoh), never a real quote; the
     * booking pipeline treats them as just that.
     */
    private function seedCatalogItems(): void
    {
        $items = [
            [
                'nama' => 'Tenda Roder 4×6 — Standar',
                'deskripsi' => 'Tenda standar untuk acara keluarga dan pertemuan kecil.',
                'kapasitas' => 'Kapasitas 40 orang',
                'packages' => [
                    PackageTier::Basic->value => ['harga' => 1_500_000, 'keterangan' => 'Tenda 4×6, 40 kursi, meja, instalasi listrik'],
                    PackageTier::Standard->value => ['harga' => 2_400_000, 'keterangan' => 'Standar + pelaminan, karpet, lampu hias'],
                    PackageTier::Premium->value => ['harga' => 3_600_000, 'keterangan' => 'Standard + sound system dan panggung mini'],
                ],
            ],
            [
                'nama' => 'Tenda Roder 6×12 — Premium',
                'deskripsi' => 'Tenda sedang untuk resepsi pernikahan dan acara kantor.',
                'kapasitas' => 'Kapasitas 100 orang',
                'packages' => [
                    PackageTier::Basic->value => ['harga' => 3_200_000, 'keterangan' => 'Tenda 6×12, 100 kursi, meja, instalasi listrik'],
                    PackageTier::Standard->value => ['harga' => 4_800_000, 'keterangan' => 'Standar + pelaminan, karpet, lampu hias'],
                    PackageTier::Premium->value => ['harga' => 6_500_000, 'keterangan' => 'Premium + sound system dan panggung'],
                ],
            ],
            [
                'nama' => 'Tenda Roder 10×20 — Plaza',
                'deskripsi' => 'Tenda luas untuk konser, bazar, dan acara besar.',
                'kapasitas' => 'Kapasitas 250 orang',
                'packages' => [
                    PackageTier::Basic->value => ['harga' => 7_500_000, 'keterangan' => 'Tenda 10×20, 250 kursi, meja, instalasi listrik'],
                    PackageTier::Standard->value => ['harga' => 10_500_000, 'keterangan' => 'Standar + panggung rigging dasar'],
                    PackageTier::Premium->value => ['harga' => 14_000_000, 'keterangan' => 'Premium + panggung rigging dan sound system lengkap'],
                ],
            ],
        ];

        foreach ($items as $data) {
            $item = CatalogItem::factory()->approved()->withoutPackages()->create([
                'nama' => $data['nama'],
                'slug' => Str::slug($data['nama']),
                'deskripsi' => $data['deskripsi'],
                'kapasitas' => $data['kapasitas'],
            ]);

            foreach ($data['packages'] as $tier => $package) {
                CatalogPackage::factory()->create([
                    'catalog_item_id' => $item->id,
                    'tier' => $tier,
                    'harga' => $package['harga'],
                    'keterangan' => $package['keterangan'],
                ]);
            }
        }
    }
}
