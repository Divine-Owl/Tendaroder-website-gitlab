<?php

namespace App\Support;

/**
 * The house's rule-keyed notice mechanism, of which the sign-in page is one
 * reader.
 *
 * A visitor bounced to the sign-in page with no explanation looks like a
 * bug, so both forced logouts — a revoked account and the Web Manager's
 * idle timeout — flash a notice that says what happened. The approval centre
 * reads the same mechanism: a decision that was already taken flashes its own
 * rule rather than a wording. The copy is Indonesian first and English
 * second, and it is keyed by a stable rule: the view reads the pair, it never
 * compares a message string.
 */
class SessionNotice
{
    /**
     * The session key the notice is flashed under.
     */
    public const KEY = 'session_notice';

    /**
     * The rule of a logout caused by a revoked account.
     */
    public const ACCOUNT_INACTIVE = 'account_inactive';

    /**
     * The rule of a logout caused by the idle timeout.
     */
    public const IDLE_TIMEOUT = 'idle_timeout';

    /**
     * The rule of a decision that was already taken.
     *
     * The same rule answers the budget and the content queue too: one rule
     * for all three queues (concept/08-reports-audit.md:72-94).
     */
    public const KEPUTUSAN_SUDAH_DIAMBIL = 'keputusan_sudah_diambil';

    /**
     * The bilingual copy of every notice, keyed by the stable rule.
     *
     * The Indonesian line is the one the sign-in page shows first; the
     * English line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        self::ACCOUNT_INACTIVE => [
            'id' => 'Akun Anda dinonaktifkan, sesi telah diakhiri.',
            'en' => 'Your account was disabled, so the session has ended.',
        ],
        self::IDLE_TIMEOUT => [
            'id' => 'Sesi berakhir karena tidak ada aktivitas selama 30 menit.',
            'en' => 'Your session ended after 30 minutes without activity.',
        ],
        self::KEPUTUSAN_SUDAH_DIAMBIL => [
            'id' => 'Keputusan atas baris ini sudah diambil.',
            'en' => 'This row has already been decided.',
        ],
    ];

    /**
     * Flash the notice of the given rule into the session.
     *
     * The rule is flashed, not the copy: the copy map stays the one place
     * the wording lives, so a reworded line never loses its companion.
     */
    public static function flash(string $rule): void
    {
        session()->flash(self::KEY, $rule);
    }

    /**
     * The notice waiting on this screen, or null when there is none.
     *
     * With no argument the behaviour is unchanged: the sign-in page reads the
     * notice waiting for it. With a rule, the pair is returned only when that
     * rule is the one waiting — so a screen reads only the notice it owns and
     * never another page's.
     *
     * The pair is read, never compared: the screen renders whatever the copy
     * map says about the rule it was given.
     *
     * @return array{id: string, en: string}|null
     */
    public static function current(?string $rule = null): ?array
    {
        $waiting = session()->get(self::KEY);

        if (! is_string($waiting) || ! isset(self::COPY[$waiting])) {
            return null;
        }

        if ($rule !== null && $waiting !== $rule) {
            return null;
        }

        return self::COPY[$waiting];
    }
}
