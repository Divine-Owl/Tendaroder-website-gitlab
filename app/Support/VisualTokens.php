<?php

namespace App\Support;

/**
 * The locked visual direction, as data (concept/11-ui-visual-direction.md:46-104).
 *
 * The map is a mirror, never a second authority: `resources/css/app.css`
 * declares the values and the configuration screen displays them read-only
 * (ruling R16). A test asserts that every token named here is declared in
 * the stylesheet with the same value, so the direction and the
 * implementation can never drift apart.
 *
 * The direction's palette table names a photographic overlay as its eighth
 * entry (`--scrim`, "only an overlay above a photograph"). That is not a
 * user-interface colour and the stylesheet does not declare it, so the map
 * does not name it either: the map is exactly what the stylesheet carries.
 */
class VisualTokens
{
    /**
     * The palette, in the direction's order.
     *
     * The names carry Tailwind v4's `--color-` prefix, because that is the
     * namespace the stylesheet declares them in — and the namespace a
     * utility class may read.
     *
     * `--color-on-photo` (revision 2026-11-07) is the one token that never
     * takes a dark override: text over photography sits on a dark scrim in
     * both themes, so the value here is the value in both.
     *
     * @var array<string, string>
     */
    private const PALETTE = [
        '--color-ivory' => '#EDE5D9',
        '--color-paper' => '#E1D7C6',
        '--color-ink' => '#4A443C',
        '--color-ink-70' => '#655D51',
        '--color-hairline' => '#D5CAB8',
        '--color-brand-blue' => '#4D616A',
        '--color-brand-blue-bright' => '#6E8590',
        '--color-brand-blue-deep' => '#42545E',
        '--color-forest' => '#1E3F30',
        '--color-rust' => '#9A4529',
        '--color-on-photo' => '#EDE5D9',
    ];

    /**
     * The five type roles of the direction, in its order.
     *
     * Each role carries its family and its scale, with both languages in
     * one string: the direction states the roles in one table, and the
     * screen shows the same line the direction does.
     *
     * @var list<array{peran: string, keluarga: string, skala: string}>
     */
    public const TYPE_ROLES = [
        [
            'peran' => 'Display',
            'keluarga' => 'Didone (Bodoni Moda atau setara / or equivalent)',
            'skala' => '80 / 64 / 48 px desktop, 44 / 36 px mobile; line-height 0.95–1.05; tracking −0.02em',
        ],
        [
            'peran' => 'Judul bagian / Section title',
            'keluarga' => 'Didone',
            'skala' => '40 / 32 px',
        ],
        [
            'peran' => 'Label & navigasi / Labels & nav',
            'keluarga' => 'Grotesque lebar, kapital / wide grotesque, caps',
            'skala' => '13 px, tracking 0.14em, uppercase',
        ],
        [
            'peran' => 'Teks isi / Body',
            'keluarga' => 'Grotesque netral / neutral grotesque',
            'skala' => '17 px / 1.6 desktop, 16 px mobile, max 68ch',
        ],
        [
            'peran' => 'Angka & tabel / Figures & tables',
            'keluarga' => 'Grotesque dengan tabular numerals / grotesque with tabular numerals',
            'skala' => '15 px, rata kanan / right-aligned',
        ],
    ];

    /**
     * The palette, token by token.
     *
     * @return array<string, string> the token and its value, in the direction's order
     */
    public static function all(): array
    {
        return self::PALETTE;
    }
}
