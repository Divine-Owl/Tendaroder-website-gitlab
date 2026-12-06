<?php

namespace App\Enums;

/**
 * The seventeen event types (concept/pages/booking.md:28-34).
 *
 * The display text carries slashes and parentheses — "Pernikahan/Lamaran",
 * "Acara Keagamaan (Pengajian/Tarawih/Buka Puasa)" — and it travels in a URL
 * filter (`/gallery?jenis=pernikahan_lamaran`), so the **stored value is a
 * snake_case key** and the wording lives in `label()`.
 *
 * This is the one enum whose database value is not its label: every screen
 * renders a type through the enum, never through `ucfirst()`.
 */
enum JenisAcara: string
{
    case Event = 'event';

    case Bazaar = 'bazaar';

    case PentasSeni = 'pentas_seni';

    case MajelisTalim = 'majelis_talim';

    case AnniversaryBikers = 'anniversary_bikers';

    case RapatPerusahaan = 'rapat_perusahaan';

    case TasyakuranRumah = 'tasyakuran_rumah';

    case PestaUlangTahun = 'pesta_ulang_tahun';

    case PernikahanLamaran = 'pernikahan_lamaran';

    case PeresmianPerusahaan = 'peresmian_perusahaan';

    case AcaraMusikKonser = 'acara_musik_konser';

    case KompetisiPerlombaan = 'kompetisi_perlombaan';

    case TendaDukaPemakaman = 'tenda_duka_pemakaman';

    case KhitananSunatan = 'khitanan_sunatan';

    case AcaraKeagamaan = 'acara_keagamaan';

    case AcaraKenegaraanPemilu = 'acara_kenegaraan_pemilu';

    case Lainnya = 'lainnya';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * The specification's own Indonesian wording, exactly — the slashes and
     * the parentheses are part of it — paired with its English companion so
     * an English UI renders the same type.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Event => ['id' => 'Event', 'en' => 'Event'],
            self::Bazaar => ['id' => 'Bazaar', 'en' => 'Bazaar'],
            self::PentasSeni => ['id' => 'Pentas Seni', 'en' => 'Arts Performance'],
            self::MajelisTalim => ['id' => "Majelis Ta'lim", 'en' => 'Religious Study Circle'],
            self::AnniversaryBikers => ['id' => 'Anniversary Bikers', 'en' => 'Bikers Anniversary'],
            self::RapatPerusahaan => ['id' => 'Rapat Perusahaan', 'en' => 'Company Meeting'],
            self::TasyakuranRumah => ['id' => 'Tasyakuran Rumah', 'en' => 'House Thanksgiving'],
            self::PestaUlangTahun => ['id' => 'Pesta Ulang Tahun', 'en' => 'Birthday Party'],
            self::PernikahanLamaran => ['id' => 'Pernikahan/Lamaran', 'en' => 'Wedding/Engagement'],
            self::PeresmianPerusahaan => ['id' => 'Peresmian Perusahaan', 'en' => 'Company Inauguration'],
            self::AcaraMusikKonser => ['id' => 'Acara Musik/Konser', 'en' => 'Music Concert'],
            self::KompetisiPerlombaan => ['id' => 'Kompetisi/Perlombaan', 'en' => 'Competition/Contest'],
            self::TendaDukaPemakaman => ['id' => 'Tenda Duka/Pemakaman', 'en' => 'Funeral Tent'],
            self::KhitananSunatan => ['id' => 'Khitanan/Sunatan', 'en' => 'Circumcision'],
            self::AcaraKeagamaan => ['id' => 'Acara Keagamaan (Pengajian/Tarawih/Buka Puasa)', 'en' => 'Religious Event (Study Circle/Tarawih/iftar)'],
            self::AcaraKenegaraanPemilu => ['id' => 'Acara Kenegaraan/Pemilu', 'en' => 'National Event/Election'],
            self::Lainnya => ['id' => 'Lainnya', 'en' => 'Other'],
        };
    }
}
