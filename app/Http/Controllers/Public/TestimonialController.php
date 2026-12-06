<?php

namespace App\Http\Controllers\Public;

use App\Models\Testimonial;
use Illuminate\Http\Request;

/**
 * The testimonials page (concept/pages/testimonials.md).
 *
 * The long single-column list — not a card grid: the quote in the display
 * role, the name and the context in small caps, a hairline between the
 * quotes.
 */
class TestimonialController extends PublicController
{
    /**
     * The bilingual copy of the testimonials page.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'title' => [
            'id' => 'Testimoni',
            'en' => 'Testimonials',
        ],
        'subline' => [
            'id' => 'Cerita dari pihak yang memakai layanan kami.',
            'en' => 'What the people who used our services say.',
        ],
        'placeholder' => [
            'id' => 'Kata mereka yang pernah bekerja sama dengan kami.',
            'en' => 'Words from those who have worked with us.',
        ],
        'empty' => [
            'id' => 'Belum ada testimoni.',
            'en' => 'There is no testimonial yet.',
        ],
    ];

    /**
     * The testimonials page.
     */
    public function index(Request $request)
    {
        $testimonials = Testimonial::disetujui()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        return $this->publicView('public.testimonials', [
            'english' => self::COPY,
            'testimonials' => $testimonials,
            'title' => 'Testimoni — PT Tenda Roder Indonesia',
            'description' => 'Testimoni klien PT Tenda Roder Indonesia tentang sewa tenda roder dan perlengkapan event.',
            'canonical' => route('testimonials.index'),
        ]);
    }
}
