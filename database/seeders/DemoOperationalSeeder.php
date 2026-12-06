<?php

namespace Database\Seeders;

use App\Approvals\ApprovalSnapshotRecorder;
use App\Audit\AuditLogger;
use App\Budget\BudgetSummary;
use App\Enums\AccountStatus;
use App\Enums\BudgetEventStatus;
use App\Enums\EventStatus;
use App\Enums\EventVendorStatus;
use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Enums\VendorStatus;
use App\Models\ApprovalSnapshot;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\KontenSitus;
use App\Models\Pengeluaran;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * The demo-ready operational (staff/manager/owner) data for the preview
 * instance: enough coherent rows for the dashboards, registers and approval
 * queues to look alive.
 *
 * Public content is deliberately untouched here — that lives in DemoSeeder.
 * Everything in this seeder is operational data, and every block is
 * idempotent: users use updateOrCreate, everything else uses firstOrCreate
 * keyed on stable identity, and approval snapshots/audit rows are written
 * only when a row is actually created (so re-running never duplicates them).
 *
 * Run with DB_DATABASE=test_preview_main php artisan db:seed --class=DemoOperationalSeeder --force
 */
class DemoOperationalSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedUsers();

            // Events/vendors/budgets are kept as real-looking business data;
            // order rows are not seeded because they require a client account
            // (NOT NULL FK) and no client sign-in accounts remain.
            [$event1, $event2, $event3, $event4] = $this->seedEvents();
            $vendors = $this->seedVendors();
            $this->seedCooperations($event1, $event2, $event4, $vendors);
            $this->seedBudgets($event1, $event2);
            $this->seedContentProposals();
        });

        $this->command?->info('DemoOperationalSeeder complete.');
    }

    // ─────────────────────────────────────────────────────────────────
    // USERS
    // ─────────────────────────────────────────────────────────────────

    public function seedUsers(): void
    {
        $this->reconcileLegacyEmails();

        // Only the real business accounts ship (owner decision 2026-11-09):
        // no demo/test sign-in accounts remain. Names are generic role labels
        // (not personal names) so a fresh production install starts clean.
        $this->upsertUser('owner@tendaroderindonesia.my.id', 'Guntur Priyambodo', Role::Owner, '081399900001', null, [], true);
        $this->upsertUser('manager@tendaroderindonesia.my.id', 'Manager', Role::Manager, '081399900002', null, [], true);
        $this->upsertUser('developer@tendaroderindonesia.my.id', 'Dev', Role::WebManager, '081399900009', null, [], true);
    }

    /**
     * Rename the pre-migration principal email to its current address.
     *
     * The demo was seeded with `…@tendaroder.test` addresses (user decision
     * 2026-11-05 moved them to `…@tendaroderindonesia.my.id`). Renaming the
     * existing row keeps one Owner/Manager/Web Manager instead of inserting
     * a duplicate when the seeder runs on a database that still holds the
     * old address — the same guard DemoSeeder's idempotency check exists
     * for. A database that already has the new address is left untouched.
     */
    public function reconcileLegacyEmails(): void
    {
        foreach ([
            'owner@tendaroder.test' => 'owner@tendaroderindonesia.my.id',
            'manager@tendaroder.test' => 'manager@tendaroderindonesia.my.id',
            'webmanager@tendaroder.test' => 'developer@tendaroderindonesia.my.id',
        ] as $old => $new) {
            if (! User::where('email', $new)->exists()) {
                User::where('email', $old)->update(['email' => $new]);
            }
        }
    }

    private function upsertUser(
        string $email,
        string $nama,
        Role $peran,
        string $telepon,
        ?StaffSubclass $subKelas = null,
        array $izinModul = [],
        bool $harusGantiPassword = false,
    ): User {
        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'nama' => $nama,
                'telepon' => $telepon,
                'password' => Hash::make('password'),
                'peran' => $peran,
                'status' => AccountStatus::Aktif,
                'sub_kelas_staff' => $subKelas,
                'izin_modul' => $izinModul,
            ],
        );

        // The flag is not fillable: it is set after the row, like the
        // controllers do.
        if ($harusGantiPassword) {
            $user->harus_ganti_password = true;
            $user->save();
        }

        return $user;
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function owner(): User
    {
        return $this->user('owner@tendaroderindonesia.my.id');
    }

    // ─────────────────────────────────────────────────────────────────
    // EVENTS
    // ─────────────────────────────────────────────────────────────────

    /**
     * @return array{0: Event, 1: Event, 2: Event, 3: Event}
     */
    private function seedEvents(): array
    {
        $event1 = Event::firstOrCreate(['nama_event' => 'Pernikahan Adit & Sari'], [
            'tanggal_event' => now()->addDays(35)->toDateString(),
            'lokasi' => 'Bandung',
            'alamat' => 'Gedung Graha Manggala Bhakti, Jl. Jend. Sudirman No. 46, Bandung',
            'jam_mulai' => '10:00',
            'deskripsi' => 'Resepsi pernikahan: tenda, dekorasi pelaminan dan katering tamu.',
            'status_event' => EventStatus::DalamPersiapan,
            'client_id' => null,
        ]);

        $event2 = Event::firstOrCreate(['nama_event' => 'Seminar Kewirausahaan SMK'], [
            'tanggal_event' => now()->addDays(21)->toDateString(),
            'lokasi' => 'Jakarta',
            'alamat' => 'Aula SMKN 1 Jakarta, Jl. Budi Utomo No. 7, Jakarta Pusat',
            'jam_mulai' => '08:00',
            'deskripsi' => 'Seminar kewirausahaan untuk siswa SMK, dengan tenda dan sound system.',
            'status_event' => EventStatus::Direncanakan,
            'client_id' => null,
        ]);

        $event3 = Event::firstOrCreate(['nama_event' => 'Festival UMKM Kota Tangerang'], [
            'tanggal_event' => now()->subDays(20)->toDateString(),
            'lokasi' => 'Tangerang',
            'alamat' => 'Alun-alun Kota Tangerang, Jl. Kisamaun, Tangerang',
            'jam_mulai' => '09:00',
            'deskripsi' => 'Festival UMKM yang telah selesai dilaksanakan.',
            'status_event' => EventStatus::Selesai,
            'client_id' => null,
        ]);

        $event4 = Event::firstOrCreate(['nama_event' => 'Halal Bihalal PT Maju Bersama'], [
            'tanggal_event' => now()->addDays(45)->toDateString(),
            'lokasi' => 'Bekasi',
            'alamat' => 'Kantor PT Maju Bersama, Jl. Industri Raya, Cikarang, Bekasi',
            'jam_mulai' => '13:00',
            'deskripsi' => 'Acara halal bihalalal kantor, kebutuhan tenda untuk ruang utama.',
            'status_event' => EventStatus::Direncanakan,
            'client_id' => null,
        ]);

        $this->need($event1, 'Tenda Roder 6×12', 2, 3_200_000);
        $this->need($event1, 'Pelaminan & dekorasi', 1, 5_000_000);
        $this->need($event1, 'Paket konsumsi 200 porsi', 200, 45_000);

        $this->need($event2, 'Tenda Roder 6×12', 1, 3_200_000);
        $this->need($event2, 'Sound system utama', 1, 4_500_000);

        $this->need($event3, 'Tenda Roder 10×20', 2, 7_500_000);
        $this->need($event3, 'Sound system lengkap', 1, 6_000_000);

        $this->need($event4, 'Tenda Roder 4×6', 4, 500_000);

        return [$event1, $event2, $event3, $event4];
    }

    private function need(Event $event, string $nama, int $jumlah, int $harga): KebutuhanEvent
    {
        return KebutuhanEvent::firstOrCreate(
            ['event_id' => $event->id, 'nama_kebutuhan' => $nama],
            ['jumlah' => $jumlah, 'harga' => $harga],
        );
    }

    // ─────────────────────────────────────────────────────────────────
    // VENDORS
    // ─────────────────────────────────────────────────────────────────

    /**
     * @return array{tenda: Vendor, sound: Vendor, konsumsi: Vendor, dekorasi: Vendor}
     */
    private function seedVendors(): array
    {
        $tenda = Vendor::firstOrCreate(['nama_vendor' => 'PT Roder Utama'], [
            'jenis_vendor' => 'Tenda',
            'alamat' => 'Jl. Sudirman 88, Jakarta',
            'kontak' => '081390000011',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        $sound = Vendor::firstOrCreate(['nama_vendor' => 'CV Sinar Audio'], [
            'jenis_vendor' => 'Sound System',
            'alamat' => 'Jl. Asia Afrika 12, Bandung',
            'kontak' => '081390000012',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        $konsumsi = Vendor::firstOrCreate(['nama_vendor' => 'Dapur Berkah Catering'], [
            'jenis_vendor' => 'Konsumsi',
            'alamat' => 'Jl. Margonda Raya 44, Depok',
            'kontak' => '081390000013',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        $dekorasi = Vendor::firstOrCreate(['nama_vendor' => 'Rumah Dekor Pelaminan'], [
            'jenis_vendor' => 'Dekorasi',
            'alamat' => 'Jl. Dago 7, Bandung',
            'kontak' => '081390000014',
            'status_vendor' => VendorStatus::Nonaktif,
        ]);

        return [
            'tenda' => $tenda,
            'sound' => $sound,
            'konsumsi' => $konsumsi,
            'dekorasi' => $dekorasi,
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    // EVENT ↔ VENDOR COOPERATION
    // ─────────────────────────────────────────────────────────────────

    private function seedCooperations(Event $event1, Event $event2, Event $event4, array $vendors): void
    {
        $needEvent1Dekor = $this->need($event1, 'Pelaminan & dekorasi', 1, 5_000_000);
        $needEvent1Konsumsi = $this->need($event1, 'Paket konsumsi 200 porsi', 200, 45_000);
        $needEvent2Sound = $this->need($event2, 'Sound system utama', 1, 4_500_000);
        $needEvent2Tenda = $this->need($event2, 'Tenda Roder 6×12', 1, 3_200_000);
        $needEvent4Tenda = $this->need($event4, 'Tenda Roder 4×6', 4, 500_000);

        // Pending relations — the Owner's vendor queue.
        $this->cooperate($event1, $vendors['dekorasi'], $needEvent1Dekor, EventVendorStatus::MenungguPersetujuan);
        $this->cooperate($event2, $vendors['sound'], $needEvent2Sound, EventVendorStatus::MenungguPersetujuan);
        $this->cooperate($event4, $vendors['tenda'], $needEvent4Tenda, EventVendorStatus::MenungguPersetujuan);

        // Approved relations — snapshot + audit via the real approve flow.
        $this->cooperate($event1, $vendors['konsumsi'], $needEvent1Konsumsi, EventVendorStatus::Disetujui);
        $this->cooperate($event2, $vendors['tenda'], $needEvent2Tenda, EventVendorStatus::Disetujui);
    }

    private function cooperate(
        Event $event,
        Vendor $vendor,
        KebutuhanEvent $need,
        EventVendorStatus $status,
    ): void {
        $relation = EventVendor::firstOrCreate(
            [
                'event_id' => $event->id,
                'vendor_id' => $vendor->id,
                'kebutuhan_event_id' => $need->id,
            ],
            ['status_vendor' => $status, 'alasan_penolakan' => null],
        );

        if ($status === EventVendorStatus::Disetujui && $relation->wasRecentlyCreated) {
            ApprovalSnapshotRecorder::record(
                $this->owner(),
                'event_vendor',
                $relation->id,
                $this->vendorFrozenPayload($relation),
            );

            AuditLogger::record(
                $this->owner(),
                'setujui',
                'vendor',
                $relation->id,
                ['status_vendor' => EventVendorStatus::MenungguPersetujuan->value],
                $relation->auditPayload(),
            );
        }
    }

    private function vendorFrozenPayload(EventVendor $relation): array
    {
        return [
            'id_event_vendor' => $relation->id,
            'id_event' => $relation->event_id,
            'nama_event' => $relation->event?->nama_event,
            'tanggal_event' => $relation->event?->tanggal_event?->toDateString(),
            'id_vendor' => $relation->vendor_id,
            'nama_vendor' => $relation->vendor?->nama_vendor,
            'jenis_vendor' => $relation->vendor?->jenis_vendor,
            'id_kebutuhan' => $relation->kebutuhan_event_id,
            'nama_kebutuhan' => $relation->need?->nama_kebutuhan,
            'status_vendor' => EventVendorStatus::Disetujui->value,
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    // BUDGETS
    // ─────────────────────────────────────────────────────────────────

    private function seedBudgets(Event $event1, Event $event2): void
    {
        // Event 1 — approved lines (one within limit, one over), one pending.
        $b1 = $this->budget($event1, 'Penyewaan Tenda & Panggung', 'Penyewaan Tenda', 15_000_000, BudgetEventStatus::Disetujui);
        $this->expense($b1, 'Deposit tenda 4×6', 6_000_000, '2026-10-15');
        $this->expense($b1, 'Sewa panggung mini', 6_000_000, '2026-10-20');

        $b2 = $this->budget($event1, 'Konsumsi Tamu', 'Konsumsi', 8_000_000, BudgetEventStatus::Disetujui);
        $this->expense($b2, 'Catering tamu 200 porsi', 5_000_000, '2026-10-18');
        $this->expense($b2, 'Tambah konsumsi 40 porsi', 4_500_000, '2026-10-22'); // over the 8jt plan

        $this->budget($event1, 'Dekorasi Pelaminan', 'Dekorasi', 5_000_000, BudgetEventStatus::MenungguPersetujuan);

        // Event 2 — one approved line.
        $b3 = $this->budget($event2, 'Sound System & Multimedia', 'Sound System', 6_000_000, BudgetEventStatus::Disetujui);
        $this->expense($b3, 'Sewa sound system utama', 4_500_000, '2026-10-25');
    }

    private function budget(
        Event $event,
        string $nama,
        string $kategori,
        int $anggaran,
        BudgetEventStatus $status,
    ): BudgetEvent {
        $budget = BudgetEvent::firstOrCreate(
            ['event_id' => $event->id, 'nama_anggaran' => $nama],
            [
                'kategori_biaya' => $kategori,
                'anggaran' => $anggaran,
                'status_budget' => $status,
                'catatan_penolakan' => null,
            ],
        );

        if ($status === BudgetEventStatus::Disetujui && $budget->wasRecentlyCreated) {
            $budget->loadMissing('event', 'expenses');

            ApprovalSnapshotRecorder::record(
                $this->owner(),
                'budget',
                $budget->id,
                $this->budgetFrozenPayload($budget),
            );

            AuditLogger::record(
                $this->owner(),
                'setujui',
                'budget',
                $budget->id,
                ['status_budget' => BudgetEventStatus::MenungguPersetujuan->value],
                $this->budgetDecisionPayload($budget),
            );
        }

        return $budget;
    }

    private function expense(BudgetEvent $budget, string $keterangan, int $jumlah, string $tanggal): void
    {
        Pengeluaran::firstOrCreate(
            ['budget_event_id' => $budget->id, 'keterangan' => $keterangan],
            ['jumlah' => $jumlah, 'tanggal_pengeluaran' => $tanggal],
        );
    }

    private function budgetFrozenPayload(BudgetEvent $budget): array
    {
        $summary = BudgetSummary::ofBudget($budget);

        return [
            'id_budget' => $budget->id,
            'id_event' => $budget->event_id,
            'nama_event' => $budget->event?->nama_event,
            'tanggal_event' => $budget->event?->tanggal_event?->toDateString(),
            'nama_anggaran' => $budget->nama_anggaran,
            'kategori_biaya' => $budget->kategori_biaya,
            'anggaran' => (int) $budget->anggaran,
            'realisasi' => $summary->realisasi,
            'sisa' => $summary->sisa(),
            'status_batas' => $summary->statusBatas()->value,
        ];
    }

    private function budgetDecisionPayload(BudgetEvent $budget): array
    {
        return [
            'status_budget' => $budget->status_budget->value,
            'catatan_penolakan' => $budget->catatan_penolakan,
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    // CONTENT PROPOSALS
    // ─────────────────────────────────────────────────────────────────

    private function seedContentProposals(): void
    {
        // Authored by the Web Manager (the Marketing staff account is gone).
        $webManager = $this->user('developer@tendaroderindonesia.my.id');

        KontenSitus::firstOrCreate(
            ['jenis' => KontenJenis::Area, 'slug' => 'area-cibubur-proposal'],
            [
                'judul' => 'Area Cibubur',
                'ringkasan' => 'Proposal halaman layanan area Cibubur dan sekitarnya.',
                'isi' => 'Layanan tenda untuk acara di kawasan Cibubur, Bekasi dan sekitarnya.',
                'status' => KontenStatus::Menunggu,
                'penulis_id' => $webManager->id,
            ],
        );

        KontenSitus::firstOrCreate(
            ['jenis' => KontenJenis::Artikel, 'slug' => 'panduan-rapat-perusahaan-proposal'],
            [
                'judul' => 'Panduan mengakomodasi rapat perusahaan',
                'ringkasan' => 'Artikel panduan kebutuhan tenda dan akomodasi acara perusahaan.',
                'isi' => 'Langkah menyiapkan tenda, sound system dan katering untuk acara perusahaan.',
                'jenis_artikel' => JenisArtikel::Panduan,
                'status' => KontenStatus::Menunggu,
                'penulis_id' => $webManager->id,
            ],
        );
    }
}
