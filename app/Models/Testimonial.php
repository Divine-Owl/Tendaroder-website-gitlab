<?php

namespace App\Models;

use App\Enums\KontenStatus;
use App\Models\Concerns\GovernedContent;
use Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A testimonial — one quote with the person who said it
 * (concept/pages/testimonials.md:10-21).
 *
 * `pemberi` is who said the quote; `penulis_id` is the account that proposed
 * the row. They are different people, and the columns keep them apart.
 */
#[Fillable(['kutipan', 'pemberi', 'konteks', 'sumber', 'urutan', 'penulis_id'])]
class Testimonial extends Model
{
    /** @use HasFactory<TestimonialFactory> */
    use GovernedContent, HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => KontenStatus::class,
            'penulis_id' => 'integer',
            'disetujui_oleh' => 'integer',
            'disetujui_pada' => 'datetime',
            'urutan' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }
}
