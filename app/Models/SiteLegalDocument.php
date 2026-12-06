<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One legal document — terms, privacy or license.
 *
 * The Owner or Manager writes it once the business's real legal data is in
 * hand. A document with no body is unpublished: the public page for it shows
 * a neutral "not published yet" state rather than the old placeholder text.
 */
#[Fillable(['doc_type', 'title_id', 'title_en', 'body_id', 'body_en', 'updated_by_id'])]
class SiteLegalDocument extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'updated_by_id' => 'integer',
        ];
    }

    /**
     * Whether the document has a real body in at least one language.
     */
    public function isPublished(): bool
    {
        return filled($this->body_id) || filled($this->body_en);
    }

    /**
     * The account that last updated the document.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }
}
