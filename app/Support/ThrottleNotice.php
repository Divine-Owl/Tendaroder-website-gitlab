<?php

namespace App\Support;

/**
 * The notice a throttled request answers with.
 *
 * A visitor whose request was refused deserves to know why: the limiter is
 * invisible, so the refusal would look like a broken page. The copy is
 * Indonesian first and English second, and it lives in one place so every
 * throttled route says the same thing.
 */
class ThrottleNotice
{
    /**
     * The bilingual copy of the throttle notice.
     *
     * The Indonesian line is shown first; the English line is the companion
     * rendered beneath it.
     *
     * @var array{id: string, en: string}
     */
    public const COPY = [
        'id' => 'Terlalu banyak permintaan. Silakan coba lagi sebentar lagi.',
        'en' => 'Too many requests. Please try again in a moment.',
    ];

    /**
     * The copy pair the throttled page renders.
     *
     * @return array{id: string, en: string}
     */
    public static function copy(): array
    {
        return self::COPY;
    }
}
