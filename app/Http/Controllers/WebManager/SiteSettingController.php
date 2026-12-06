<?php

namespace App\Http\Controllers\WebManager;

use App\Audit\AuditLogger;
use App\Enums\Module;
use App\Enums\SettingGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\WebManager\UpdateSettingsRequest;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\VisualTokens;
use App\Support\WebManagerNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The site configuration (concept/pages/web-manager.md:131-149).
 *
 * The configuration is a set of key/value rows, one screen writing them
 * group by group. A save writes every submitted key and audits **one**
 * change that carries only the keys that changed: a log that fills with
 * unchanged saves makes the Owner's filters useless.
 *
 * The appearance group is the one group this screen never writes: the
 * visual tokens are the locked direction's values, displayed read-only
 * (ruling R16).
 */
class SiteSettingController extends Controller
{
    /**
     * The keys the screen writes, with the group each belongs to.
     *
     * @var array<string, SettingGroup>
     */
    private const KEYS = [
        'identitas.nama' => SettingGroup::Identitas,
        'identitas.tagline' => SettingGroup::Identitas,
        'identitas.logo_media_id' => SettingGroup::Identitas,
        'identitas.favicon_media_id' => SettingGroup::Identitas,
        'identitas.hero_media_id' => SettingGroup::Identitas,
        'kontak.whatsapp' => SettingGroup::Kontak,
        'kontak.email' => SettingGroup::Kontak,
        'kontak.alamat' => SettingGroup::Kontak,
        'kontak.sosial' => SettingGroup::Kontak,
        'navigasi.utama' => SettingGroup::Navigasi,
        'navigasi.footer' => SettingGroup::Navigasi,
        'bahasa.default' => SettingGroup::Bahasa,
        'bahasa.toggle_en' => SettingGroup::Bahasa,
        'seo.judul' => SettingGroup::Seo,
        'seo.deskripsi' => SettingGroup::Seo,
        'seo.gambar_media_id' => SettingGroup::Seo,
        'seo.canonical_dasar' => SettingGroup::Seo,
    ];

    /**
     * The configuration screen.
     *
     * Read is authorised here, on the server: the platform role and the
     * content module's read are two different questions, and both must
     * answer yes.
     */
    public function edit(): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('read-module', Module::Content);

        return view('web-manager.settings.index', [
            // The current values: a key the screen has never written shows
            // the specification's own default.
            'values' => $this->currentValues(),
            'mediaOptions' => Media::query()->orderBy('nama')->get(),
            // The tokens are shown, never edited: the direction is the only
            // authority on looks (ruling R16).
            'tokens' => VisualTokens::all(),
            'typeRoles' => VisualTokens::TYPE_ROLES,
            // The English companion of a failed field is resolved from the
            // stable rule keys the request remembered, so the copy survives
            // a reworded Indonesian message.
            'english' => UpdateSettingsRequest::englishMessages(session(UpdateSettingsRequest::FAILURE_KEYS, [])),
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * Apply the settings the request describes.
     *
     * Every submitted key is written and the change is audited in the same
     * transaction: a configuration that was written without its audit row
     * is exactly what the audit log exists to prevent.
     */
    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();
        $values = $request->values();

        DB::transaction(function () use ($actor, $values): void {
            $before = [];
            $after = [];

            foreach ($values as $key => $value) {
                $current = SiteSetting::get($key);

                if ($current != $value) {
                    $before[$key] = $current;
                    $after[$key] = $value;
                }

                SiteSetting::put($key, $value, self::KEYS[$key]);
            }

            // A save that changed nothing writes no row.
            if ($before !== []) {
                AuditLogger::record($actor, 'ubah', 'konfigurasi', null, $before, $after);
            }
        });

        WebManagerNotice::flash(WebManagerNotice::KONFIGURASI_TERSIMPAN);

        return redirect()->route('admin.site');
    }

    /**
     * The current value of every key the screen writes.
     *
     * @return array<string, mixed>
     */
    private function currentValues(): array
    {
        $values = [];

        foreach (array_keys(self::KEYS) as $key) {
            $values[$key] = SiteSetting::get($key);
        }

        return $values;
    }
}
