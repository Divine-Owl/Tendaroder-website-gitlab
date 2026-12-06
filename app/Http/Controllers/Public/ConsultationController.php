<?php

namespace App\Http\Controllers\Public;

use App\Audit\AuditLogger;
use App\Enums\OrderKind;
use App\Enums\Role;
use App\Http\Requests\Public\StoreConsultationRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The consultation form (concept/pages/consultation.md).
 *
 * The same gate as the booking, with the consultation's own three fields: a
 * consultation is a conversation, so it asks for no date, no location and no
 * item. It lands in the same queue as the booking, under its own kind.
 */
class ConsultationController extends PublicController
{
    /**
     * The bilingual copy of the consultation screens.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'title' => [
            'id' => 'Konsultasi',
            'en' => 'Consultation',
        ],
        'subline' => [
            'id' => 'Ceritakan kebutuhan acara Anda; tim kami akan membalas.',
            'en' => 'Tell us about your event; our team will reply.',
        ],
        'gate.guest' => [
            'id' => 'Konsultasi tersedia untuk akun Client yang terdaftar — masuk, atau daftar dulu.',
            'en' => 'Consultation is for registered Client accounts — sign in, or register first.',
        ],
        'gate.signIn' => [
            'id' => 'Masuk',
            'en' => 'Sign in',
        ],
        'gate.register' => [
            'id' => 'Daftar',
            'en' => 'Register',
        ],
        'gate.role' => [
            'id' => 'Formulir konsultasi hanya untuk akun Client.',
            'en' => 'The consultation form belongs to Client accounts.',
        ],
        'gate.dashboard' => [
            'id' => 'Ke dashboard Anda',
            'en' => 'Go to your dashboard',
        ],
        'field.topik' => [
            'id' => 'Topik',
            'en' => 'Topic',
        ],
        'field.preferensi_waktu' => [
            'id' => 'Preferensi tanggal/waktu',
            'en' => 'Preferred date and time — optional',
        ],
        'field.keterangan' => [
            'id' => 'Kebutuhan singkat',
            'en' => 'Short needs — optional',
        ],
        'contact.email' => [
            'id' => 'Email',
            'en' => 'Email',
        ],
        'contact.telepon' => [
            'id' => 'Telepon',
            'en' => 'Phone',
        ],
        'submit' => [
            'id' => 'Kirim',
            'en' => 'Send',
        ],
    ];

    /**
     * The consultation screen — the form for a Client, the gate for everyone
     * else.
     */
    public function create(Request $request): View
    {
        $client = $request->user();

        if ($client === null) {
            return $this->gate($request, 'guest');
        }

        if ($client->role() !== Role::Client) {
            return $this->gate($request, 'role');
        }

        return $this->publicView('public.consultation.form', [
            'english' => $this->copy(),
            // The English companion of a failed field is resolved from the
            // stable copy keys the request remembered, so the copy survives a
            // reworded Indonesian message.
            'englishErrors' => StoreConsultationRequest::englishMessages(session(StoreConsultationRequest::FAILURE_KEYS, [])),
            // The account's own details, as text: the form never accepts them
            // from the payload.
            'email' => $client->email,
            'telepon' => $client->telepon,
            'title' => 'Konsultasi — PT Tenda Roder Indonesia',
            'description' => 'Konsultasi kebutuhan acara Anda dengan PT Tenda Roder Indonesia.',
            'canonical' => route('consultation.create'),
        ]);
    }

    /**
     * Create the consultation the request describes.
     *
     * The refusal lives here, on the submit, because the gate is a screen and
     * not middleware: a Guest is sent to the sign-in page with the intended
     * URL stored, so the visitor lands back on the form.
     *
     * The payload is resolved after that refusal, so the request's own
     * authorisation answers 403 for a signed-in account that is not a Client,
     * and its rules answer for the fields. The order row and the audit row
     * commit together or not at all.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user() === null) {
            return redirect()->guest(route('login'));
        }

        $consultation = app(StoreConsultationRequest::class);

        $client = Auth::user();

        $order = DB::transaction(function () use ($consultation, $client): Order {
            $order = Order::create([
                // The kind comes from the route the request came through, and
                // the Client is the signed-in account: neither is ever read
                // from the payload.
                'jenis' => OrderKind::Konsultasi,
                'client_id' => $client->id,
                'topik' => (string) $consultation->input('topik'),
                'preferensi_waktu' => $consultation->input('preferensi_waktu'),
                'keterangan' => $consultation->input('keterangan'),
            ]);

            // The status is the column's own default, and a column default is
            // the database's: the model instance does not know it until the
            // row is read back. The audit row carries the stored status, so
            // the instance is refreshed before the payload is built.
            $order->refresh();

            // The vocabulary is closed: a creation is `buat` on the `event`
            // entity, keyed by the order's own id.
            AuditLogger::record($client, 'buat', 'event', $order->id, null, $this->orderPayload($order));

            return $order;
        });

        // The toast is rendered by the Client dashboard (Task 33); the flash
        // is set here, so the screen that shows it never has to guess.
        return redirect()->route('client.dashboard')->with('order_created', $order->id);
    }

    /**
     * The gate screen.
     *
     * The session remembers the page the visitor came from, so the sign-in
     * page honours it and the visitor lands back on the form.
     *
     * @param  'guest'|'role'  $mode
     */
    private function gate(Request $request, string $mode): View
    {
        $request->session()->put('url.intended', $request->getRequestUri());

        return $this->publicView('public.consultation.gate', [
            'english' => $this->copy(),
            'mode' => $mode,
            'intended' => $request->getRequestUri(),
            'title' => 'Konsultasi — PT Tenda Roder Indonesia',
            'description' => 'Konsultasi kebutuhan acara Anda dengan PT Tenda Roder Indonesia.',
            'canonical' => route('consultation.create'),
        ]);
    }

    /**
     * The copy of the consultation screens: the screen's own lines and the
     * note the two forms share.
     *
     * @return array<string, array{id: string, en: string}>
     */
    private function copy(): array
    {
        return array_merge(self::COPY, [
            // The shared note lives in the request's copy map, so the two
            // forms can never word it differently.
            'contact' => StoreConsultationRequest::ORDER_FIELD_COPY['contact'],
        ]);
    }

    /**
     * The facts of the order an audit row carries.
     *
     * Only non-secret facts reach the payload: it is stored verbatim, so no
     * credential may ever be written to it. The Client's id is the
     * submitting account's own, and the payload never names another.
     *
     * @return array<string, mixed>
     */
    private function orderPayload(Order $order): array
    {
        return [
            'id_pesanan' => $order->id,
            'jenis' => $order->jenis->value,
            'status_pesanan' => $order->status->value,
            'topik' => $order->topik,
            'preferensi_waktu' => $order->preferensi_waktu,
            'keterangan' => $order->keterangan,
            'client_id' => $order->client_id,
        ];
    }
}
