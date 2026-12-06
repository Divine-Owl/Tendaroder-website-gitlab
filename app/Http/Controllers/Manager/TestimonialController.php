<?php

namespace App\Http\Controllers\Manager;

use App\Audit\AuditLogger;
use App\Enums\KontenStatus;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The testimonials the Manager manages (owner decision 2026-11-09).
 *
 * The Manager curates the page's testimonials: it adds a review (e.g. from
 * the business's Google reviews), reflects it, and posts it to the website.
 * Posting is the Manager's own decision here — unlike the catalogue, there is
 * no separate Owner approval step for a testimonial: the Manager is the one
 * who runs this part of the public face.
 */
class TestimonialController extends Controller
{
    /**
     * The bilingual copy of the screens.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'title' => ['id' => 'Testimoni', 'en' => 'Testimonials'],
        'lede' => [
            'id' => 'Kelola testimoni yang tampil di situs. Tambahkan ulasan (mis. dari Google), lalu pilih untuk dipublikasikan.',
            'en' => 'Manage the testimonials that appear on the site. Add a review (e.g. from Google), then choose to publish it.',
        ],
        'add' => ['id' => 'Tambah Testimoni', 'en' => 'Add testimonial'],
        'empty' => ['id' => 'Belum ada testimoni.', 'en' => 'No testimonials yet.'],
        'colQuote' => ['id' => 'Kutipan', 'en' => 'Quote'],
        'colBy' => ['id' => 'Dari', 'en' => 'From'],
        'colContext' => ['id' => 'Konteks', 'en' => 'Context'],
        'colStatus' => ['id' => 'Status', 'en' => 'Status'],
        'colActions' => ['id' => 'Aksi', 'en' => 'Action'],
        'edit' => ['id' => 'Ubah', 'en' => 'Edit'],
        'post' => ['id' => 'Publikasikan', 'en' => 'Publish'],
        'unpost' => ['id' => 'Tarik', 'en' => 'Unpublish'],
        'archive' => ['id' => 'Arsipkan', 'en' => 'Archive'],
        'formCreateTitle' => ['id' => 'Tambah Testimoni', 'en' => 'Add testimonial'],
        'formEditTitle' => ['id' => 'Ubah Testimoni', 'en' => 'Edit testimonial'],
        'fieldQuote' => ['id' => 'Kutipan', 'en' => 'Quote'],
        'fieldBy' => ['id' => 'Nama pemberi', 'en' => 'Reviewer name'],
        'fieldContext' => ['id' => 'Konteks (opsional)', 'en' => 'Context (optional)'],
        'fieldSource' => ['id' => 'Sumber (opsional)', 'en' => 'Source (optional)'],
        'fieldNumber' => ['id' => 'No. urut (opsional)', 'en' => 'Order number (optional)'],
        'save' => ['id' => 'Simpan', 'en' => 'Save'],
        'cancel' => ['id' => 'Batal', 'en' => 'Cancel'],
        'saved' => ['id' => 'Testimoni disimpan.', 'en' => 'Testimonial saved.'],
        'posted' => ['id' => 'Testimoni dipublikasikan.', 'en' => 'Testimonial published.'],
        'unposted' => ['id' => 'Testimoni ditarik.', 'en' => 'Testimonial unpublished.'],
        'archived' => ['id' => 'Testimoni diarsipkan.', 'en' => 'Testimonial archived.'],
    ];

    /**
     * The testimonial list.
     */
    public function index(): View
    {
        Gate::authorize('write-module', Module::Content);

        $testimonials = Testimonial::query()
            ->with('author')
            ->orderByDesc('id')
            ->get();

        return view('manager.testimonials.index', [
            'copy' => self::COPY,
            'testimonials' => $testimonials,
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * The empty form.
     */
    public function create(): View
    {
        Gate::authorize('write-module', Module::Content);

        return view('manager.testimonials.form', [
            'copy' => self::COPY,
            'testimonial' => new Testimonial,
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * Store a new testimonial (draft until posted).
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('write-module', Module::Content);

        $validated = $this->validated($request);
        $actor = Auth::user();

        DB::transaction(function () use ($actor, $validated): void {
            $testimonial = new Testimonial($validated);
            $testimonial->penulis_id = $actor->getKey();
            // The governance fields are not fillable (a crafted payload may not
            // publish itself), so the status is set directly here.
            $testimonial->status = KontenStatus::Draf;
            $testimonial->save();

            AuditLogger::record($actor, 'buat', 'testimonial', $testimonial->getKey(), null, $this->auditPayload($testimonial));
        });

        return redirect()->route('manager.testimonials.index')->with('notice', self::COPY['saved']);
    }

    /**
     * The edit form.
     */
    public function edit(Request $request, Testimonial $testimonial): View
    {
        Gate::authorize('write-module', Module::Content);

        return view('manager.testimonials.form', [
            'copy' => self::COPY,
            'testimonial' => $testimonial,
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * Update a testimonial.
     */
    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        Gate::authorize('write-module', Module::Content);

        $validated = $this->validated($request);
        $actor = Auth::user();

        DB::transaction(function () use ($actor, $testimonial, $validated): void {
            $before = $this->auditPayload($testimonial);
            $testimonial->update($validated);
            AuditLogger::record($actor, 'ubah', 'testimonial', $testimonial->getKey(), $before, $this->auditPayload($testimonial));
        });

        return redirect()->route('manager.testimonials.index')->with('notice', self::COPY['saved']);
    }

    /**
     * Post a testimonial to the website (set approved).
     */
    public function post(Request $request, Testimonial $testimonial): RedirectResponse
    {
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $testimonial): void {
            $before = $this->auditPayload($testimonial);
            // The governance fields are not fillable, so they are set directly.
            $testimonial->status = KontenStatus::Disetujui;
            $testimonial->disetujui_oleh = $actor->getKey();
            $testimonial->disetujui_pada = now();
            $testimonial->catatan_penolakan = null;
            $testimonial->save();
            AuditLogger::record($actor, 'ubah', 'testimonial', $testimonial->getKey(), $before, $this->auditPayload($testimonial));
        });

        return redirect()->route('manager.testimonials.index')->with('notice', self::COPY['posted']);
    }

    /**
     * Unpublish a testimonial (back to draft).
     */
    public function unpost(Request $request, Testimonial $testimonial): RedirectResponse
    {
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $testimonial): void {
            $before = $this->auditPayload($testimonial);
            // The governance fields are not fillable, so they are set directly.
            $testimonial->status = KontenStatus::Draf;
            $testimonial->disetujui_oleh = null;
            $testimonial->disetujui_pada = null;
            $testimonial->save();
            AuditLogger::record($actor, 'ubah', 'testimonial', $testimonial->getKey(), $before, $this->auditPayload($testimonial));
        });

        return redirect()->route('manager.testimonials.index')->with('notice', self::COPY['unposted']);
    }

    /**
     * Archive a testimonial (soft delete).
     */
    public function archive(Request $request, Testimonial $testimonial): RedirectResponse
    {
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $testimonial): void {
            $before = $this->auditPayload($testimonial);
            $testimonial->delete();
            AuditLogger::record($actor, 'ubah', 'testimonial', $testimonial->getKey(), $before, $this->auditPayload($testimonial));
        });

        return redirect()->route('manager.testimonials.index')->with('notice', self::COPY['archived']);
    }

    /**
     * The validated testimonial fields.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'kutipan' => ['required', 'string', 'max:1000'],
            'pemberi' => ['required', 'string', 'max:255'],
            'konteks' => ['nullable', 'string', 'max:255'],
            'sumber' => ['nullable', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    /**
     * The audited facts of one testimonial.
     *
     * @return array<string, mixed>
     */
    private function auditPayload(Testimonial $testimonial): array
    {
        return [
            'kutipan' => $testimonial->kutipan,
            'pemberi' => $testimonial->pemberi,
            'konteks' => $testimonial->konteks,
            'sumber' => $testimonial->sumber,
            'urutan' => $testimonial->urutan,
            'status' => $testimonial->status?->value,
        ];
    }
}
