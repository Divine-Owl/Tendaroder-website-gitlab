<?php

namespace App\Http\Requests\WebManager;

use App\Support\RedirectMap;

/**
 * The redirect edit form's payload.
 *
 * The edit screen carries the entry it edits in a hidden `dari_lama`, and
 * the two editable fields in `dari` and `ke`: the source of an entry may
 * change, and the map is a set of keys, not a list of rows.
 *
 * The rules are the ones the create form has, with the two differences the
 * edit needs: the entry being edited must exist, and it keeps its own
 * source.
 */
class UpdateRedirectRequest extends StoreRedirectRequest
{
    /**
     * The bilingual copy of every edit failure, on top of the create form's
     * own copy.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        ...StoreRedirectRequest::COPY,
        'dari_lama.required' => ['id' => 'Path lama wajib diisi', 'en' => 'The old path is required'],
        'dari_lama.string' => ['id' => 'Path lama tidak valid', 'en' => 'The old path is not valid'],
        'dari_lama.max' => ['id' => 'Path lama maksimal 2048 karakter', 'en' => 'The old path may be at most 2048 characters'],
        'dari_lama.sumber_ada' => ['id' => 'Path lama tidak ada pada peta pengalihan', 'en' => 'The old path is not in the redirect map'],
    ];

    /**
     * The rules an edit payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'dari_lama' => [
                'required',
                'string',
                'max:2048',
                'sumber_ada',
            ],
        ];
    }

    /**
     * The entry being edited keeps its own source.
     *
     * A source that another entry already holds is still refused: the map
     * has one target per source.
     */
    protected function sourceAlreadyInMap(string $dari): bool
    {
        $dariLama = RedirectMap::normalise((string) $this->input('dari_lama'));

        if ($dariLama !== '' && RedirectMap::normalise($dari) === $dariLama) {
            return false;
        }

        return parent::sourceAlreadyInMap($dari);
    }

    /**
     * The screen a failed submit returns to: the form of the entry that is
     * being edited.
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.seo.redirects.edit', ['dari' => $this->input('dari_lama')]);
    }
}
