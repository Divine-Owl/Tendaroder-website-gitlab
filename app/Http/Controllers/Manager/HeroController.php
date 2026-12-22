<?php

namespace App\Http\Controllers\Manager;

use App\Audit\AuditLogger;
use App\Enums\MediaFolder;
use App\Enums\SettingGroup;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\CatalogMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The hero photo (owner decision 2026-11-09).
 *
 * The homepage's hero image is a site setting, and both the Manager and the
 * Web Manager may change it — without editing code, by picking a photo from
 * the media library. This is the Manager's small screen for that one
 * setting; the Web Manager reaches the same setting through the full site
 * configuration (`admin/site`).
 */
class HeroController extends Controller
{
    /**
     * The bilingual copy of the screen.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'title' => ['id' => 'Foto Hero', 'en' => 'Hero photo'],
        'lede' => [
            'id' => 'Pilih foto yang tampil di atas beranda. Perubahan langsung tayang.',
            'en' => 'Choose the photo that shows at the top of the homepage. Changes go live immediately.',
        ],
        'label' => ['id' => 'Foto hero', 'en' => 'Hero photo'],
        'current' => ['id' => 'Foto terpilih', 'en' => 'Current photo'],
        'none' => ['id' => 'Belum ada pilihan — memakai foto hero pertama.', 'en' => 'No choice yet — using the first hero photo.'],
        'save' => ['id' => 'Simpan', 'en' => 'Save'],
        'back' => ['id' => 'Kembali', 'en' => 'Back'],
        'saved' => ['id' => 'Foto hero disimpan.', 'en' => 'Hero photo saved.'],
    ];

    /**
     * The editor.
     */
    public function edit(Request $request): View
    {
        Gate::authorize('manage-catalog');

        return view('manager.hero.form', [
            'copy' => self::COPY,
            'current' => SiteSetting::get('identitas.hero_media_id'),
            'mediaOptions' => Media::query()->orderBy('nama')->get(),
            'locale' => app()->getLocale(),
            'notice' => $request->session()->get('notice'),
        ]);
    }

    /**
     * Store the chosen hero photo.
     */
    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');

        $validated = $request->validate([
            'hero_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'hero_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,webp', 'max:5120'],
        ], [
            'hero_image.image' => 'Berkas hero harus berupa gambar.',
            'hero_image.mimes' => 'Format foto hero harus JPG atau WebP (PNG tidak didukung).',
            'hero_image.max' => 'Ukuran foto hero maksimal 5 MB.',
        ]);

        $actor = Auth::user();
        $heroId = $validated['hero_media_id'] ?? null;

        DB::transaction(function () use ($request, $actor, $heroId): void {
            $resolvedHeroId = $heroId;

            if ($request->hasFile('hero_image') && $actor instanceof User) {
                $uploaded = CatalogMedia::storeInFolder(
                    $request->file('hero_image'),
                    $actor,
                    MediaFolder::Hero,
                );
                $resolvedHeroId = $uploaded->getKey();
            }

            $before = SiteSetting::get('identitas.hero_media_id');
            $after = $resolvedHeroId;

            SiteSetting::put('identitas.hero_media_id', $resolvedHeroId, SettingGroup::Identitas);

            if ($before != $after) {
                AuditLogger::record($actor, 'ubah', 'konfigurasi', null, [
                    'identitas.hero_media_id' => $before,
                ], [
                    'identitas.hero_media_id' => $after,
                ]);
            }
        });

        return redirect()->route('manager.hero.edit')->with('notice', self::COPY['saved']);
    }
}
