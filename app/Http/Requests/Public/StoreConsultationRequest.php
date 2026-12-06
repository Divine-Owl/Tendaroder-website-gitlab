<?php

namespace App\Http\Requests\Public;

use App\Http\Requests\Concerns\HandlesOrderFields;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The consultation payload (concept/pages/consultation.md:17-25).
 *
 * A consultation is a conversation: a topic, an optional preferred time and
 * an optional short note. It asks for no date, no location and no item, and
 * the payload names no Client — the signed-in account is the one that asks.
 */
#[RedirectToRoute('consultation.create')]
class StoreConsultationRequest extends FormRequest
{
    use HandlesOrderFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, so the booking's failures never overwrite
     * the consultation's.
     */
    public const FAILURE_KEYS = 'consultation_failure_keys';

    /**
     * The bilingual copy of the consultation's own failures, keyed by the
     * stable copy key.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'topik.required' => ['id' => 'Topik wajib diisi', 'en' => 'The topic is required'],
        'topik.string' => ['id' => 'Topik tidak valid', 'en' => 'The topic is not valid'],
        'topik.max' => ['id' => 'Topik maksimal 255 karakter', 'en' => 'The topic may be at most 255 characters'],
        'preferensi_waktu.string' => ['id' => 'Preferensi waktu tidak valid', 'en' => 'The preferred time is not valid'],
        'preferensi_waktu.max' => ['id' => 'Preferensi waktu maksimal 255 karakter', 'en' => 'The preferred time may be at most 255 characters'],
    ];

    /**
     * Only a Client account may consult.
     *
     * The gate is called here, before the rules run, so an operational role
     * gets a 403 instead of a validation error it could use to probe the form.
     */
    public function authorize(): bool
    {
        return $this->hasClientAccount();
    }

    /**
     * The rules a consultation payload must satisfy.
     *
     * The preferred date and time is free text — the specification types it
     * as a text field, not a date.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->orderFieldRules(),
            'topik' => ['required', 'string', 'max:255'],
            'preferensi_waktu' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The Indonesian half of the bilingual copy.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];

        foreach (self::COPY as $key => $copy) {
            $messages[$key] = $copy['id'];
        }

        return array_merge($messages, $this->orderFieldMessages());
    }
}
