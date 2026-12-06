<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One numbered step of a help article.
 *
 * A step is a short instruction, optionally illustrated by a screenshot of
 * the actual UI. Steps render in `urutan` order under the article's intro.
 */
#[Fillable(['wiki_article_id', 'urutan', 'text_id', 'text_en', 'media_id'])]
class WikiArticleStep extends Model
{
    /** @use HasFactory<\Database\Factories\WikiArticleStepFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'wik_article_id' => 'integer',
            'urutan' => 'integer',
            'media_id' => 'integer',
        ];
    }

    /**
     * The article the step belongs to.
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(WikiArticle::class);
    }

    /**
     * The screenshot that illustrates the step, when one is attached.
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
