<?php

namespace App\Support;

/**
 * The notice the content workspace leaves after a proposal, as `WebManagerNotice`
 * leaves the platform notices after a change.
 *
 * The shape is `SessionNotice`'s: the stable rule key is flashed, the copy map
 * holds the wording, and the screen renders the pair it is given. The view
 * never compares a message string, so a reworded line never loses its English
 * companion.
 */
class ContentNotice
{
    /**
     * The session key the notice is flashed under.
     */
    public const KEY = 'content_notice';

    /**
     * The rule of a proposal that was sent to the Owner.
     */
    public const USULAN_TERKIRIM = 'usulan_terkirim';

    /**
     * The rule of a proposal that was deleted.
     */
    public const KONTEN_DIHAPUS = 'konten_dihapus';

    /**
     * The bilingual copy of every notice, keyed by the stable rule.
     *
     * The Indonesian line is the one the screen shows first; the English line
     * is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        self::USULAN_TERKIRIM => [
            'id' => 'Usulan terkirim ke Owner.',
            'en' => 'The proposal was sent to the Owner.',
        ],
        self::KONTEN_DIHAPUS => [
            'id' => 'Konten dihapus.',
            'en' => 'The content was deleted.',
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
