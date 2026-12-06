<?php

namespace App\Support;

use App\Models\SiteLegalDocument;

/**
 * The site's legal-document state (owner decision 2026-11-09).
 *
 * One home for "are the legal documents ready?" so the launchpad on every
 * dashboard asks the same question as the public pages.
 */
final class LegalStatus
{
    /**
     * Whether every required document carries a body in at least one language.
     */
    public static function isComplete(): bool
    {
        foreach (['terms', 'privacy', 'license'] as $type) {
            $document = SiteLegalDocument::where('doc_type', $type)->first();

            if ($document === null || ! $document->isPublished()) {
                return false;
            }
        }

        return true;
    }

    /**
     * The opposite of complete — the flag the launchpad reads.
     */
    public static function isPending(): bool
    {
        return ! self::isComplete();
    }
}
