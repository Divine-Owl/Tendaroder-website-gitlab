<?php

namespace App\Http\Requests\Public;

use App\Enums\CatalogItemType;
use App\Enums\JenisAcara;
use App\Http\Requests\Concerns\HandlesOrderFields;
use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * The booking payload (concept/pages/booking.md:16-26).
 *
 * The request is the authority on the checklist: the packages it validates
 * are the packages it hands the controller, so a line can never be stored that
 * the validator never saw.
 *
 * The payload names no Client and no status: `client_id` is the signed-in
 * account and the status is the column's default, so a crafted payload cannot
 * book for somebody else or confirm its own booking.
 */
#[RedirectToRoute('booking')]
class StoreBookingRequest extends FormRequest
{
    use HandlesOrderFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, so the consultation's failures never
     * overwrite the booking's.
     */
    public const FAILURE_KEYS = 'booking_failure_keys';

    /**
     * The bilingual copy of the booking's own failures, keyed by the stable
     * copy key.
     *
     * The `items` entry is the checklist rule's own message: a closure rule
     * has no rule name for the validator to look up, so it names its message
     * itself.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'jenis_acara.required' => ['id' => 'Jenis acara wajib diisi', 'en' => 'The event type is required'],
        'jenis_acara.enum' => ['id' => 'Jenis acara tidak valid', 'en' => 'The event type is not valid'],
        'tanggal_acara.required' => ['id' => 'Tanggal acara wajib diisi', 'en' => 'The event date is required'],
        'tanggal_acara.date' => ['id' => 'Tanggal acara harus berupa tanggal yang valid', 'en' => 'The event date must be a valid date'],
        'tanggal_acara.after_or_equal' => ['id' => 'Tanggal acara tidak boleh di masa lalu', 'en' => 'The event date may not be in the past'],
        'lokasi.required' => ['id' => 'Lokasi acara wajib diisi', 'en' => 'The event location is required'],
        'lokasi.string' => ['id' => 'Lokasi acara tidak valid', 'en' => 'The event location is not valid'],
        'lokasi.max' => ['id' => 'Lokasi acara maksimal 255 karakter', 'en' => 'The event location may be at most 255 characters'],
        'items.array' => ['id' => 'Kebutuhan layanan tidak valid', 'en' => 'The service needs are not valid'],
        'items.integer' => ['id' => 'Nilai item katalog tidak valid', 'en' => 'The catalogue item value is not valid'],
        'items' => ['id' => 'Item katalog belum disetujui', 'en' => 'The catalogue item is not approved'],
        // The a la carte lines: one approved single item each, guarded by the
        // mirror of the checklist's rule. The closure names its own message,
        // so its key is the field it guards.
        'satuan.array' => ['id' => 'Item satuan tidak valid', 'en' => 'The single items are not valid'],
        'satuan.integer' => ['id' => 'Nilai item satuan tidak valid', 'en' => 'The single item value is not valid'],
        'satuan' => ['id' => 'Item satuan belum disetujui', 'en' => 'The single item is not approved'],
        // The quantities: one map keyed by package id and item id, one number
        // per line. Absent means one.
        'jumlah.array' => ['id' => 'Jumlah tidak valid', 'en' => 'The quantities are not valid'],
        'jumlah.integer' => ['id' => 'Jumlah harus berupa angka', 'en' => 'The quantity must be a number'],
        'jumlah.min' => ['id' => 'Jumlah minimal 1', 'en' => 'The quantity must be at least 1'],
        'jumlah.max' => ['id' => 'Jumlah maksimal 999', 'en' => 'The quantity may be at most 999'],
    ];

    /**
     * The approved packages of this request, loaded once.
     *
     * @var Collection<int, CatalogPackage>|null
     */
    private ?Collection $approved = null;

    /**
     * The approved single items of this request, loaded once.
     *
     * @var Collection<int, CatalogItem>|null
     */
    private ?Collection $approvedSingles = null;

    /**
     * Only a Client account may book.
     *
     * The gate is called here, before the rules run, so an operational role
     * gets a 403 instead of a validation error it could use to probe the form.
     */
    public function authorize(): bool
    {
        return $this->hasClientAccount();
    }

    /**
     * The rules a booking payload must satisfy.
     *
     * The checklist is optional: an empty list is a booking the team asks
     * about at confirmation (concept/pages/booking.md:78-79).
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->orderFieldRules(),
            'jenis_acara' => ['required', Rule::enum(JenisAcara::class)],
            // A booking for yesterday is not a booking.
            'tanggal_acara' => ['required', 'date', 'after_or_equal:today'],
            'lokasi' => ['required', 'string', 'max:255'],
            'items' => ['nullable', 'array'],
            'items.*' => ['integer', $this->approvedPackageRule()],
            // The a la carte lines: one approved single item each, the mirror
            // of the checklist.
            'satuan' => ['nullable', 'array'],
            'satuan.*' => ['integer', $this->approvedSingleRule()],
            // The quantities, keyed by package id and item id. One number per
            // line; a line the Client leaves out keeps the default of one.
            'jumlah' => ['nullable', 'array'],
            'jumlah.*' => ['integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * The Indonesian half of the bilingual copy.
     *
     * The checklist's items are numbered, so the validator reads the integer
     * rule's message through the wildcard key; the stable copy key stays
     * `items.integer`, so the English companion resolves from the same entry
     * as the Indonesian line.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];

        foreach (self::COPY as $key => $copy) {
            $messages[$key] = $copy['id'];
        }

        $messages['items.*.integer'] = $messages['items.integer'];
        $messages['satuan.*.integer'] = $messages['satuan.integer'];
        // The quantities are a map too, so each of the three rules reads its
        // Indonesian line through the wildcard key.
        $messages['jumlah.*.integer'] = $messages['jumlah.integer'];
        $messages['jumlah.*.min'] = $messages['jumlah.min'];
        $messages['jumlah.*.max'] = $messages['jumlah.max'];

        return array_merge($messages, $this->orderFieldMessages());
    }

    /**
     * The packages the Client actually asked for — the approved ones, keyed by
     * id.
     *
     * This is the collection the controller stores: it is the same query the
     * rule validated against, so there is no second lookup and no chance of
     * storing a package the validator never saw.
     *
     * @return Collection<int, CatalogPackage>
     */
    public function packages(): Collection
    {
        $ids = $this->input('items', []);

        if (! is_array($ids)) {
            return new Collection;
        }

        return $this->approvedPackages()->only($ids);
    }

    /**
     * The single items the Client actually asked for — the approved ones,
     * keyed by id.
     *
     * The same collection the rule validated against, so an a la carte line
     * can never be stored that the validator never saw.
     *
     * @return Collection<int, CatalogItem>
     */
    public function singles(): Collection
    {
        $ids = $this->input('satuan', []);

        if (! is_array($ids)) {
            return new Collection;
        }

        return $this->approvedSingles()->only($ids);
    }

    /**
     * The quantity posted for one line, or one when the Client left it out.
     *
     * The map is keyed by package id and item id, so a package line and a
     * single line each read their own number here. A package line that posts
     * nothing keeps the one it always had.
     */
    public function quantity(int $id): int
    {
        $value = $this->input('jumlah.'.$id);

        return is_numeric($value) ? (int) $value : 1;
    }

    /**
     * The packages of the approved catalogue items — the one query the
     * checklist is validated against.
     *
     * @return Collection<int, CatalogPackage>
     */
    private function approvedPackages(): Collection
    {
        return $this->approved ??= CatalogPackage::query()
            ->whereHas('item', fn (Builder $query): Builder => $query->disetujui())
            ->with('item')
            ->get()
            ->keyBy('id');
    }

    /**
     * The approved single items — the one query the a la carte lines are
     * validated against.
     *
     * @return Collection<int, CatalogItem>
     */
    private function approvedSingles(): Collection
    {
        return $this->approvedSingles ??= CatalogItem::query()
            ->disetujui()
            ->where('jenis', CatalogItemType::Satuan)
            ->get()
            ->keyBy('id');
    }

    /**
     * The checklist rule: a package of an approved catalogue item.
     *
     * The rule is a closure, so it names its own message and the failure
     * lands on the item it guards (`items.0`).
     */
    private function approvedPackageRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            // A value that is not a number at all is the `integer` rule's
            // failure; this rule stays silent about it.
            if (! is_numeric($value)) {
                return;
            }

            if (! $this->approvedPackages()->has((int) $value)) {
                $fail(self::COPY['items']['id']);
            }
        };
    }

    /**
     * The a la carte rule: an approved single item.
     *
     * The mirror of `approvedPackageRule()`: the rule is a closure, so it
     * names its own message and the failure lands on the item it guards
     * (`satuan.0`).
     */
    private function approvedSingleRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            // A value that is not a number at all is the `integer` rule's
            // failure; this rule stays silent about it.
            if (! is_numeric($value)) {
                return;
            }

            if (! $this->approvedSingles()->has((int) $value)) {
                $fail(self::COPY['satuan']['id']);
            }
        };
    }
}
