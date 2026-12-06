<?php

namespace App\Support;

/**
 * The notice the platform screens leave after an action
 * (concept/pages/web-manager.md:194-202).
 *
 * The shape is `SessionNotice`'s: a stable rule key is flashed, the copy map
 * holds the wording, and the screen renders the pair it is given. The view
 * never compares a message string, so a reworded line never loses its
 * English companion.
 */
class WebManagerNotice
{
    /**
     * The session key the notice is flashed under.
     */
    public const KEY = 'web_manager_notice';

    /**
     * The rule of a successful upload or edit.
     */
    public const MEDIA_TERSIMPAN = 'media_tersimpan';

    /**
     * The rule of a successful replace.
     */
    public const MEDIA_DIGANTI = 'media_diganti';

    /**
     * The rule of a successful delete.
     */
    public const MEDIA_DIHAPUS = 'media_dihapus';

    /**
     * The rule of a refused delete: the row is still in use.
     */
    public const MEDIA_DIPAKAI = 'media_dipakai';

    /**
     * The rule of a missing file: the row's picture is not on the disk.
     */
    public const MEDIA_TIDAK_DITEMUKAN = 'media_tidak_ditemukan';

    /**
     * The rule of a saved content row.
     */
    public const KONTEN_TERSIMPAN = 'konten_tersimpan';

    /**
     * The rule of a deleted content row.
     */
    public const KONTEN_DIHAPUS = 'konten_dihapus';

    /**
     * The rule of a restored content row.
     */
    public const KONTEN_DIPULIHKAN = 'konten_dipulihkan';

    /**
     * The rule of a refused restore: the old version's hero image is gone.
     */
    public const KONTEN_GAGAL_DIPULIHKAN = 'konten_gagal_dipulihkan';

    /**
     * The rule of a refused delete: the row still has child pages.
     */
    public const KONTEN_BER_ANAK = 'konten_ber_anak';

    /**
     * The rule of a saved configuration.
     */
    public const KONFIGURASI_TERSIMPAN = 'konfigurasi_tersimpan';

    /**
     * The rule of a saved robots.txt.
     */
    public const ROBOTS_TERSIMPAN = 'robots_tersimpan';

    /**
     * The rule of a saved redirect entry.
     */
    public const REDIRECT_TERSIMPAN = 'redirect_tersimpan';

    /**
     * The rule of a deleted redirect entry.
     */
    public const REDIRECT_DIHAPUS = 'redirect_dihapus';

    /**
     * The rule of an imported redirect map.
     */
    public const REDIRECT_DIIMPOR = 'redirect_diimpor';

    /**
     * The rule of an exported redirect map.
     */
    public const REDIRECT_DIEKSPOR = 'redirect_diekspor';

    /**
     * The rule of a refused import.
     */
    public const IMPOR_GAGAL = 'impor_gagal';

    /**
     * The rule of a refused export.
     */
    public const EKSPOR_GAGAL = 'ekspor_gagal';

    /**
     * The rule of a created account.
     */
    public const AKUN_DIBUAT = 'akun_dibuat';

    /**
     * The rule of a revoked account.
     */
    public const AKUN_DICABUT = 'akun_dicabut';

    /**
     * The rule of a reactivated account.
     */
    public const AKUN_DIAKTIFKAN = 'akun_diaktifkan';

    /**
     * The rule of a reset initial password.
     */
    public const AKUN_KATA_SANDI_DISETEL = 'akun_kata_sandi_disetel';

    /**
     * The rule of a changed first password.
     */
    public const KATA_SANDI_DIGANTI = 'kata_sandi_diganti';

    /**
     * The rule of a cleared public cache.
     */
    public const CACHE_DIBERSIHKAN = 'cache_dibersihkan';

    /**
     * The rule of a successful backup.
     */
    public const BACKUP_BERHASIL = 'backup_berhasil';

    /**
     * The rule of a failed backup.
     */
    public const BACKUP_GAGAL = 'backup_gagal';

    /**
     * The rule of a successful data export.
     */
    public const EKSPOR_BERHASIL = 'ekspor_berhasil';

    /**
     * The rule of the maintenance mode being switched on.
     */
    public const MODE_AKTIF = 'mode_aktif';

    /**
     * The rule of the maintenance mode being switched off.
     */
    public const MODE_NONAKTIF = 'mode_nonaktif';

    /**
     * The rule of a refused first password: the new one is the current one.
     */
    public const KATA_SANDI_SAMA = 'kata_sandi_sama';

    /**
     * The bilingual copy of every notice, keyed by the stable rule.
     *
     * The Indonesian line is the one the screen shows first; the English line
     * is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        self::MEDIA_TERSIMPAN => [
            'id' => 'Media tersimpan.',
            'en' => 'The media was saved.',
        ],
        self::MEDIA_DIGANTI => [
            'id' => 'Media diganti.',
            'en' => 'The media was replaced.',
        ],
        self::MEDIA_DIHAPUS => [
            'id' => 'Media dihapus.',
            'en' => 'The media was deleted.',
        ],
        self::MEDIA_DIPAKAI => [
            'id' => 'Media dipakai di beberapa tempat dan tidak dapat dihapus.',
            'en' => 'The media is used in several places and cannot be deleted.',
        ],
        self::MEDIA_TIDAK_DITEMUKAN => [
            'id' => 'Berkas media tidak ditemukan.',
            'en' => 'The media file was not found.',
        ],
        self::KONTEN_TERSIMPAN => [
            'id' => 'Konten tersimpan.',
            'en' => 'The content was saved.',
        ],
        self::KONTEN_DIHAPUS => [
            'id' => 'Konten dihapus.',
            'en' => 'The content was deleted.',
        ],
        self::KONTEN_DIPULIHKAN => [
            'id' => 'Konten dipulihkan.',
            'en' => 'The content was restored.',
        ],
        self::KONTEN_GAGAL_DIPULIHKAN => [
            'id' => 'Konten tidak dapat dipulihkan: gambar utamanya sudah tidak ada.',
            'en' => 'The content could not be restored: its hero image is gone.',
        ],
        self::KONTEN_BER_ANAK => [
            'id' => 'Konten ini masih memiliki halaman anak, jadi tidak dapat dihapus.',
            'en' => 'This content still has child pages, so it cannot be deleted.',
        ],
        self::KONFIGURASI_TERSIMPAN => [
            'id' => 'Konfigurasi tersimpan.',
            'en' => 'The configuration was saved.',
        ],
        self::ROBOTS_TERSIMPAN => [
            'id' => 'robots.txt tersimpan.',
            'en' => 'The robots.txt was saved.',
        ],
        self::REDIRECT_TERSIMPAN => [
            'id' => 'Pengalihan tersimpan.',
            'en' => 'The redirect was saved.',
        ],
        self::REDIRECT_DIHAPUS => [
            'id' => 'Pengalihan dihapus.',
            'en' => 'The redirect was deleted.',
        ],
        self::REDIRECT_DIIMPOR => [
            'id' => 'Peta pengalihan diimpor.',
            'en' => 'The redirect map was imported.',
        ],
        self::REDIRECT_DIEKSPOR => [
            'id' => 'Peta pengalihan diekspor.',
            'en' => 'The redirect map was exported.',
        ],
        self::IMPOR_GAGAL => [
            'id' => 'Impor peta pengalihan gagal. Peta tidak berubah.',
            'en' => 'The redirect map import failed. The map did not change.',
        ],
        self::EKSPOR_GAGAL => [
            'id' => 'Ekspor peta pengalihan gagal.',
            'en' => 'The redirect map export failed.',
        ],
        self::AKUN_DIBUAT => [
            'id' => 'Akun dibuat. Kata sandi awal harus diganti saat masuk pertama.',
            'en' => 'The account was created. The initial password must be changed at the first sign-in.',
        ],
        self::AKUN_DICABUT => [
            'id' => 'Akun dicabut.',
            'en' => 'The account was revoked.',
        ],
        self::AKUN_DIAKTIFKAN => [
            'id' => 'Akun diaktifkan kembali.',
            'en' => 'The account was reactivated.',
        ],
        self::AKUN_KATA_SANDI_DISETEL => [
            'id' => 'Kata sandi awal disetel. Akun harus menggantinya saat masuk berikutnya.',
            'en' => 'The initial password was reset. The account must change it at its next sign-in.',
        ],
        self::KATA_SANDI_DIGANTI => [
            'id' => 'Kata sandi diganti.',
            'en' => 'The password was changed.',
        ],
        self::KATA_SANDI_SAMA => [
            'id' => 'Kata sandi baru harus berbeda dari kata sandi sekarang.',
            'en' => 'The new password must differ from the current one.',
        ],
        // Maintenance screen notices (concept/pages/web-manager.md:194-202).
        self::CACHE_DIBERSIHKAN => [
            'id' => 'Cache publik dibersihkan.',
            'en' => 'The public cache was cleared.',
        ],
        self::BACKUP_BERHASIL => [
            'id' => 'Backup tersimpan.',
            'en' => 'The backup was saved.',
        ],
        self::BACKUP_GAGAL => [
            'id' => 'Backup gagal. Lihat riwayat untuk alasannya.',
            'en' => 'The backup failed. See the history for the reason.',
        ],
        self::EKSPOR_BERHASIL => [
            'id' => 'Ekspor tersimpan.',
            'en' => 'The export was saved.',
        ],
        self::MODE_AKTIF => [
            'id' => 'Mode pemeliharaan aktif.',
            'en' => 'Maintenance mode is on.',
        ],
        self::MODE_NONAKTIF => [
            'id' => 'Mode pemeliharaan nonaktif.',
            'en' => 'Maintenance mode is off.',
        ],
    ];

    /**
     * Flash the notice of the given rule into the session.
     *
     * The rule is flashed, not the copy: the copy map stays the one place the
     * wording lives, so a reworded line never loses its companion.
     */
    public static function flash(string $rule): void
    {
        session()->flash(self::KEY, $rule);
    }

    /**
     * The notice waiting on the screen, or null when there is none.
     *
     * The pair is read, never compared: the screen renders whatever the copy
     * map says about the rule it was given. The rule is consumed as it is
     * read, so a notice belongs to the screen that was promised it and to
     * no other.
     *
     * @return array{id: string, en: string}|null
     */
    public static function current(): ?array
    {
        $rule = session()->get(self::KEY);

        if (! is_string($rule) || ! isset(self::COPY[$rule])) {
            return null;
        }

        session()->forget(self::KEY);

        return self::COPY[$rule];
    }
}
