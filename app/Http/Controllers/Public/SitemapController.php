<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\Sitemap;
use Illuminate\Http\Response;

/**
 * The technical SEO the crawlers read (concept/12-seo-content.md:95-117).
 *
 * Both endpoints are open: a crawler is not a signed-in account. The
 * sitemap is generated from the approved content, and `robots.txt` is the
 * Web Manager's own text with the sitemap line appended.
 */
class SitemapController extends Controller
{
    /**
     * The sitemap: the static pages and the approved content.
     */
    public function sitemap(): Response
    {
        return response()
            ->view('public.sitemap', ['entries' => Sitemap::entries()])
            ->header('Content-Type', 'application/xml');
    }

    /**
     * The robots file: the stored text and the sitemap line.
     *
     * The `Sitemap:` line is appended when the stored text does not carry
     * one, so the file can never name a stale host twice.
     */
    public function robots(): Response
    {
        $text = (string) SiteSetting::get('seo.robots', '');
        $line = 'Sitemap: '.url('/sitemap.xml');

        if (! str_contains($text, 'Sitemap:')) {
            $text = rtrim($text, "\n")."\n".$line."\n";
        }

        return response($text, 200, ['Content-Type' => 'text/plain']);
    }
}
