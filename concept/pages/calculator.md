# Kalkulator Tenda / Tent Calculator

Peran: **Guest** dan **Client** (publik). Rute: `/kalkulator`.
(EN: Public estimate of tent size and cost from a headcount.)

## Tujuan / Purpose

Menjawab dua pertanyaan sebelum pengunjung menghubungi tim: **berapa luas
tenda yang saya butuhkan**, dan **kira-kira berapa biayanya**. Hasilnya
**estimasi**, bukan penawaran — harga final ditetapkan lewat konsultasi
setelah tim melihat lokasi dan kebutuhan acara.

Answers two questions before a visitor contacts the team: how much tent they
need, and roughly what it costs. The output is an ESTIMATE, never a
quotation.

## Masukan / Inputs

Form GET, sehingga setiap estimasi punya URL yang bisa dibagikan dan tetap
bekerja tanpa JavaScript.

| Input | Nilai | Catatan |
|---|---|---|
| `tamu` | 10–5.000 | Jumlah tamu; angka di atas 5.000 dipotong ke batas |
| `tata_letak` | `berdiri` \| `banquet` \| `booth` | Berdiri (reception), banquet, booth expo |
| `tenda` | slug item katalog | Hanya item yang punya tarif per m² dan ukuran terbaca |

## Perhitungan / The Calculation

Kepadatan ruang per tamu (heuristik perencanaan, **bukan** kebijakan
perusahaan):

| Tata letak / Layout | Kepadatan / Density |
|---|---|
| Berdiri / Standing reception | 0,8 m² per tamu |
| Banquet (meja bundar) | 1,8 m² per tamu |
| Booth expo | 3,0 m² per tamu |

- `luas minimum` = ⌈tamu × kepadatan⌉, tidak pernah di bawah **24 m²** (4×6,
  tenda terkecil yang disewakan).
- **Ukuran**: tier katalog terkecil yang menampung luas tersebut. Jika tier
  berikutnya melampaui kebutuhan lebih dari **25%**, ukuran khusus dipakai —
  kuotasi 120 m² untuk kebutuhan 81 m² lebih buruk daripada 8 × 11 m.
- **Tenda modular** (Serut 12×12, Transparan 10×10 dan 10×20): ukuran tumbuh
  dalam **kelipatan bay penuh**, tidak bisa dipotong, dan ditampilkan sebagai
  **tumpukan bay** — apa yang benar-benar dibangun, bukan rentang kosong:
  - Serut, kebutuhan 270 m² → `2 × 12 × 12 m` (bukan `12 × 24 m`)
  - Transparan, baris 30 m → `10 × 20 m + 10 × 10 m` (bukan `3 × 10 × 10 m`;
    jumlah unit terkecil yang membentuk ukuran itu)
  - Ukuran yang sudah terdaftar tetap tampil polos: `10 × 20 m`, `12 × 12 m`
  Sisi bay dibaca dari tier terkecil item: tier persegi = modular, tier 4×6
  (Konvensional) = bebas.
- **Harga** = luas **terpasang** × tarif per m² item. Luas terpasang, bukan
  kebutuhan, agar angka di layar bisa diperiksa sendiri oleh pengunjung:
  6×8 m = 48 m² × Rp45.000 = Rp2.160.000, sama dengan harga tier di katalog.
- **Per tamu** = harga ÷ jumlah tamu (dibulatkan ke bawah).

## Layout

Dua kolom pada `lg`: form (1,4fr) dan panel hasil (1fr, `border
border-hairline p-8`); di ponsel panel hasil tepat di bawah form.

- Kepala halaman: judul + subline yang menyatakan ini estimasi.
- Form: jumlah tamu (input number, 44px), lalu dua `fieldset` radio:
  tata letak (dengan kepadatan tertulis) dan jenis tenda (dengan tarif per
  m² dan daftar ukuran).
- Setiap kartu jenis tenda menyatakan **cara ukurannya bertumbuh**, dipilih
  dari katalog, bukan ditebak:
  - Konvensional (tier tidak persegi) — "Ukuran bebas, minimal 4 × 6 m."
  - Serut (satu ukuran terdaftar) — "Satu ukuran asli 12 × 12 m; ukuran
    lebih besar adalah kelipatannya."
  - Transparan (dua ukuran terdaftar, 10×10 dan 10×20) — "Ukuran mengikuti
    kelipatan bay 10 × 10 m — 10 × 10 m, 10 × 20 m, dan seterusnya."
- Panel hasil (`role="status"`, `aria-live="polite"`):
  - Luas terpasang sebagai jawaban — `font-display`, tabular-nums, unit `m²`
    sebagai metadata.
  - Ukuran yang disarankan (`10 × 45 m`, ditandai "ukuran khusus" bila perlu).
  - Perkiraan biaya + `± Rp… per tamu`.
  - Daftar asumsi: jumlah tamu, kepadatan, luas minimum dibutuhkan, batas
    24 m², tarif tenda.
  - Satu baris jujur: estimasi, harga final lewat konsultasi.
  - Aksi: **Lanjut ke pemesanan** (→ `/booking` dengan item terpilih) dan
    **Konsultasi** (→ `/consultation`).
- Keadaan kosong: kalimat singkat yang mengundang pengunjung mengisi jumlah
  tamu, bukan kotak kosong.
- Keadaan tidak valid: form tetap tampil, tanpa hasil — tidak pernah galat.

## Perilaku / Behaviour

- Tanpa JavaScript: form GET mengirim dan server menghitung.
- Dengan JavaScript: perubahan input mengirim ulang form (debounce ±250ms)
  setelah form valid. Satu implementasi perhitungan (PHP), bukan dua.
- `prefers-reduced-motion` dihormati; tidak ada animasi selain transisi 200ms
  yang sudah ada.

## Tidak termasuk / Out of scope

Tidak ada penyimpanan pesanan, tidak ada pembayaran, tidak ada janji
ketersediaan. Estimasi tidak masuk ke `audit_logs` — ini bukan transaksi.
