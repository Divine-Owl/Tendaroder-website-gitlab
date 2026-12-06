<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One help-center article, written for a specific audience.
 *
 * The audience is a single role (owner, manager, staff, vendor, client,
 * web_manager); a staff article guides every staff subclass. Articles are
 * site content — the Web Manager authors and edits them from the platform.
 */
#[Fillable(['audience', 'slug', 'title_id', 'title_en', 'body_id', 'body_en', 'urutan', 'aktif', 'penulis_id'])]
class WikiArticle extends Model
{
    /** @use HasFactory<\Database\Factories\WikiArticleFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
            'penulis_id' => 'integer',
        ];
    }

    /**
     * Whether the article is currently shown.
     */
    public function scopeAktif(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * The step-by-step instructions, in reading order.
     */
    public function steps(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WikiArticleStep::class)->orderBy('urutan');
    }

    /**
     * The Web Manager who authored the article.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penulis_id');
    }
}
