<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\SiteLegalDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The site's legal documents — terms, privacy and license (owner decision
 * 2026-11-09).
 *
 * The Owner and the Manager both write the business's real legal content;
 * the `manage-legal` gate answers 403 to every other role. A document is
 * simply unpublished until it carries a body, so the public page shows a
 * neutral state rather than the old placeholder text.
 */
class LegalController extends Controller
{
    /**
     * The three documents, keyed by their route segment.
     *
     * @var array<string, string>
     */
    private const DOC_TYPES = [
        'terms' => 'terms',
        'privacy' => 'privacy',
        'license' => 'license',
    ];

    /**
     * The bilingual copy of the editor screen.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'title' => ['id' => 'Dokumen Legal', 'en' => 'Legal documents'],
        'termsLabel' => ['id' => 'Syarat & Ketentuan', 'en' => 'Terms & Conditions'],
        'privacyLabel' => ['id' => 'Kebijakan Privasi', 'en' => 'Privacy Policy'],
        'licenseLabel' => ['id' => 'Lisensi', 'en' => 'License'],
        'bodyLabel' => ['id' => 'Isi dokumen', 'en' => 'Document body'],
        'bodyHint' => [
            'id' => 'Tulis dokumen lengkap. Kosongkan untuk tidak menerbitkan halaman ini.',
            'en' => 'Write the full document. Leave empty to keep the page unpublished.',
        ],
        'save' => ['id' => 'Simpan', 'en' => 'Save'],
        'cancel' => ['id' => 'Batal', 'en' => 'Cancel'],
        'saved' => ['id' => 'Dokumen disimpan.', 'en' => 'Document saved.'],
        'notFound' => ['id' => 'Jenis dokumen tidak dikenal', 'en' => 'Unknown document type'],
    ];

    /**
     * The editor for one document.
     */
    public function edit(Request $request, string $docType): View
    {
        Gate::authorize('manage-legal');

        $enum = self::DOC_TYPES[$docType] ?? abort(404);

        $document = SiteLegalDocument::firstOrCreate(
            ['doc_type' => $enum],
            ['doc_type' => $enum],
        );

        return view('manager.legal.form', [
            'copy' => self::COPY,
            'document' => $document,
            'docType' => $docType,
            'english' => [],
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * Store the document body.
     */
    public function update(Request $request, string $docType): RedirectResponse
    {
        Gate::authorize('manage-legal');

        $enum = self::DOC_TYPES[$docType] ?? abort(404);

        $validated = $request->validate([
            'title_id' => ['nullable', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'body_id' => ['nullable', 'string', 'max:100000'],
            'body_en' => ['nullable', 'string', 'max:100000'],
        ]);

        $document = SiteLegalDocument::firstOrCreate(
            ['doc_type' => $enum],
            ['doc_type' => $enum],
        );

        $document->fill($validated);
        $document->updated_by_id = $request->user()->getKey();
        $document->save();

        return redirect()->route('manager.legal.edit', $docType)
            ->with('notice', self::COPY['saved']);
    }
}
