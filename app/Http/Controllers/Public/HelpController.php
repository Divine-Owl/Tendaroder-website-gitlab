<?php

namespace App\Http\Controllers\Public;

use App\Models\WikiArticle;
use Illuminate\View\View;

/**
 * The per-role help center (owner decision 2026-11-09).
 *
 * Each signed-in account sees the guide written for its own role — how to
 * do the things that role does on this site. The audience key maps the
 * account's role to its articles.
 */
class HelpController extends PublicController
{
    /**
     * The bilingual copy of the help center.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'title' => ['id' => 'Pusat Bantuan', 'en' => 'Help center'],
        'lede' => [
            'id' => 'Panduan singkat untuk peran Anda di situs ini.',
            'en' => 'A short guide for your role on this site.',
        ],
        'empty' => ['id' => 'Belum ada artikel untuk peran ini.', 'en' => 'No articles yet for this role.'],
        'back' => ['id' => 'Kembali ke pusat bantuan', 'en' => 'Back to the help center'],
        'roles' => [
            'owner' => ['id' => 'Pemilik', 'en' => 'Owner'],
            'manager' => ['id' => 'Manajer', 'en' => 'Manager'],
            'staff' => ['id' => 'Staf', 'en' => 'Staff'],
            'vendor' => ['id' => 'Vendor', 'en' => 'Vendor'],
            'client' => ['id' => 'Klien', 'en' => 'Client'],
            'web_manager' => ['id' => 'Web Manager', 'en' => 'Web Manager'],
        ],
    ];

    /**
     * The audience key for the signed-in account.
     */
    private function audience(): string
    {
        return match (auth()->user()?->role()->value ?? '') {
            'owner' => 'owner',
            'manager' => 'manager',
            'staff' => 'staff',
            'vendor' => 'vendor',
            'client' => 'client',
            'web_manager' => 'web_manager',
            default => abort(404),
        };
    }

    /**
     * The list of articles for the account's role.
     */
    public function index(): View
    {
        abort_unless(auth()->check(), 403);

        $audience = $this->audience();

        $articles = WikiArticle::query()
            ->where('audience', $audience)
            ->aktif()
            ->orderBy('urutan')
            ->get();

        return view('public.help.index', [
            'copy' => self::COPY,
            'articles' => $articles,
            'audience' => $audience,
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * One article.
     */
    public function show(WikiArticle $article): View
    {
        abort_unless(auth()->check(), 403);
        abort_unless($article->aktif, 404);
        abort_unless($article->audience === $this->audience(), 404);

        $article->load('steps.media');

        return view('public.help.show', [
            'copy' => self::COPY,
            'article' => $article,
            'locale' => app()->getLocale(),
        ]);
    }
}
