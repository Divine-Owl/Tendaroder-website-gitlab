<?php

namespace App\Models;

use App\Enums\SettingGroup;
use Database\Factories\SiteSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One row of the site configuration: a dotted key, its group and a JSON
 * value (concept/pages/web-manager.md:130-149).
 *
 * The specification's own values live in `DEFAULTS` rather than in a
 * seeder, so a fresh database already answers correctly and a test can assert
 * what a screen will show before anyone has saved anything.
 */
#[Fillable(['kunci', 'kelompok', 'nilai'])]
class SiteSetting extends Model
{
    /** @use HasFactory<SiteSettingFactory> */
    use HasFactory;

    /**
     * The defaults the specification states, keyed by the dotted key.
     *
     * A value the spec does not state is `null` or an empty list — never a
     * guess, because a guess ships to production. Every key names the spec
     * line it comes from.
     *
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        // Identity: name, logo, favicon, tagline — the Web Manager fills
        // these in (concept/pages/web-manager.md:130-131).
        'identitas.nama' => null,
        'identitas.logo' => null,
        'identitas.favicon' => null,
        'identitas.tagline' => null,

        // Contact: the WhatsApp number is the spec's own (:134); the rest
        // is the Web Manager's to enter (:134-135).
        'kontak.whatsapp' => '0813-1473-1956',
        'kontak.email' => null,
        'kontak.alamat' => null,
        'kontak.sosial' => [],

        // Navigation: the main menu and the footer, each an ordered list of
        // label/path pairs (:136).
        'navigasi.menu_utama' => [],
        'navigasi.footer' => [],

        // Language: Indonesian is the default and the English toggle is on
        // (:137-138).
        'bahasa.default' => 'id',
        'bahasa.toggle_en' => true,

        // SEO: title, description, share image, canonical, schema (:139-141).
        // The sitemap itself is generated, so it has no setting of its own.
        'seo.judul' => null,
        'seo.deskripsi' => null,
        'seo.gambar_berbagi' => null,
        'seo.canonical' => null,
        'seo.schema' => [],

        // The redirect map is a JSON object of {old path: new path}, the
        // import/export file being that object (ruling R10).
        'seo.redirects' => [],

        // The private areas the public crawler may not index (:139-141,
        // concept/12-seo-content.md:95-106). The `Sitemap:` line is appended
        // at render time (Task 40), never stored, so the file can never name
        // a stale host.
        'seo.robots' => 'User-agent: *'."\n"
            .'Disallow: /admin'."\n"
            .'Disallow: /owner'."\n"
            .'Disallow: /manager'."\n"
            .'Disallow: /dashboard'."\n"
            .'Disallow: /events'."\n"
            .'Disallow: /vendors'."\n"
            .'Disallow: /budgeting'."\n"
            .'Disallow: /reports'."\n"
            .'Disallow: /client',

        // Maintenance mode is off, and the public "back soon" notice is the
        // bilingual pair the 503 page renders (:153-158).
        'situs.mode_pemeliharaan' => false,
        'situs.pesan_pemeliharaan' => [
            'id' => 'Situs sedang dalam pemeliharaan. Kami segera kembali.',
            'en' => 'The site is under maintenance. We will be back shortly.',
        ],
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kelompok' => SettingGroup::class,
            'nilai' => 'array',
        ];
    }

    /**
     * The stored value, or the specification's default, or the caller's own.
     *
     * A row that stores `false` or an empty list keeps it — only a missing
     * row (or a stored null) falls back.
     *
     * A default the constant states as `null` is a default too: the
     * specification left that setting unset, so the caller's own fallback
     * must not take its place.
     */
    public static function get(string $kunci, mixed $default = null): mixed
    {
        $stored = self::query()->where('kunci', $kunci)->first()?->nilai;

        if ($stored !== null) {
            return $stored;
        }

        if (array_key_exists($kunci, self::DEFAULTS)) {
            return self::DEFAULTS[$kunci];
        }

        return $default;
    }

    /**
     * Store a value, updating the row a key already has.
     *
     * `kunci` is unique, so this is the only write path a screen needs.
     */
    public static function put(string $kunci, mixed $nilai, SettingGroup $kelompok): self
    {
        return self::query()->updateOrCreate(
            ['kunci' => $kunci],
            ['kelompok' => $kelompok, 'nilai' => $nilai],
        );
    }
}
