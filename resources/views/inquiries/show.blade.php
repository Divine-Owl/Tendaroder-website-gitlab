<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Inquiry detail' : 'Detail Permintaan' }} — {{ config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{-- The self-hosted faces: without this the internal register falls back to system fonts. --}}
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            Lewati ke konten / Skip to content
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-5xl">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b border-hairline pb-6">
                <div>
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Inquiry detail' : 'Detail Permintaan' }}</h1>
                    <p class="mt-1 text-base text-ink-70">Order detail</p>
                </div>

                <a href="{{ route('inquiries.index') }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ tval($copy['back']) }}
                </a>
            </header>

            {{-- Block 1: Data pemesan --}}
            <section class="mt-8 border-b border-hairline pb-8">
                <h2 class="text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['clientInfo']) }}</h2>
                <p class="mt-1 text-base text-ink-70">Client information</p>

                <dl class="mt-6 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt>
                            <span class="block text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['name']) }}</span>
                            <span class="mt-1 block text-base text-ink-70">Name</span>
                        </dt>
                        <dd class="mt-2 text-base">{{ $order->client->nama }}</dd>
                    </div>

                    <div>
                        <dt>
                            <span class="block text-[11px] uppercase tracking-[0.14em]">Email</span>
                            <span class="mt-1 block text-base text-ink-70">Email</span>
                        </dt>
                        <dd class="mt-2 text-base">{{ $order->client->email }}</dd>
                    </div>

                    <div>
                        <dt>
                            <span class="block text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['phone']) }}</span>
                            <span class="mt-1 block text-base text-ink-70">Phone</span>
                        </dt>
                        <dd class="mt-2 text-base">{{ $order->client->telepon ?? '—' }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Block 2: Data acara --}}
            <section class="mt-8 border-b border-hairline pb-8">
                <h2 class="text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['eventInfo']) }}</h2>
                <p class="mt-1 text-base text-ink-70">Event information</p>

                <dl class="mt-6 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                    @if ($order->jenis->value === 'pemesanan')
                        <div>
                            <dt>
                                <span class="block text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['eventType']) }}</span>
                                <span class="mt-1 block text-base text-ink-70">Event type</span>
                            </dt>
                            <dd class="mt-2 text-base">{{ tval($order->jenis_acara->label()) }}</dd>
                        </div>

                        <div>
                            <dt>
                                <span class="block text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['eventDate']) }}</span>
                                <span class="mt-1 block text-base text-ink-70">Event date</span>
                            </dt>
                            <dd class="mt-2 text-base tabular-nums">
                                @if ($order->tanggal_acara)
                                    {{ $order->tanggal_acara->day }} {{ $monthLabels[$order->tanggal_acara->format('m')] }} {{ $order->tanggal_acara->year }}
                                @else
                                    —
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt>
                                <span class="block text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['location']) }}</span>
                                <span class="mt-1 block text-base text-ink-70">Location</span>
                            </dt>
                            <dd class="mt-2 text-base">{{ $order->lokasi ?? '—' }}</dd>
                        </div>

                        @if ($order->items->isNotEmpty())
                            <div class="sm:col-span-2">
                                <dt>
                                    <span class="block text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['requestedItems']) }}</span>
                                    <span class="mt-1 block text-base text-ink-70">Requested items</span>
                                </dt>

                                <div class="overflow-x-auto">
                                <table class="mt-4 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Requested items' : 'Rincian permintaan' }}">
                                    <thead>
                                        <tr class="border-b border-hairline">
                                            <th scope="col" class="py-2 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Name' : 'Nama' }}</th>
                                            <th scope="col" class="py-2 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['vendor']) }}</th>
                                            <th scope="col" class="py-2 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">Tier</th>
                                            <th scope="col" class="py-2 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Quantity' : 'Jumlah' }}</th>
                                            <th scope="col" class="py-2 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Example price' : 'Harga Contoh' }}</th>
                                            <th scope="col" class="py-2 text-right text-[11px] uppercase tracking-[0.14em]">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($order->items as $line)
                                            {{-- The supplying vendor: an a la carte line
                                                 names the item itself, a package line its
                                                 package (older rows carry no item id at
                                                 all), so both paths are read. A line whose
                                                 item names no vendor renders nothing —
                                                 never an empty dash. --}}
                                            @php
                                                $lineItem = $line->item ?? $line->package?->item;
                                                $vendor = $lineItem?->vendor?->nama_vendor;
                                            @endphp
                                            <tr class="border-b border-hairline">
                                                <td class="py-2 pr-4 text-[13px]">{{ $line->nama_item }}</td>
                                                <td class="py-2 pr-4 text-[13px]">{{ $vendor }}</td>
                                                <td class="py-2 pr-4 text-right text-[13px]">{{ $line->tier }}</td>
                                                <td class="py-2 pr-4 text-right text-[13px] tabular-nums">{{ $line->jumlah }}</td>
                                                <td class="py-2 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($line->harga_contoh ?? 0) }}</td>
                                                <td class="py-2 text-right text-[13px] tabular-nums">{{ $rupiah($line->hargaTotal() ?? 0) }}</td>
                                            </tr>
                                        @endforeach
                                        <tr>
                                            <td colspan="5" class="py-2 pr-4 text-right text-[13px] uppercase tracking-[0.14em]">
                                                Estimasi / Estimate
                                            </td>
                                            <td class="py-2 text-right text-[13px] tabular-nums font-medium">
                                                {{ $rupiah($order->estimasi()) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                                </div>
                            </div>
                        @endif

                        @if ($order->keterangan)
                            <div class="sm:col-span-2">
                                <dt>
                                    <span class="block text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['keterangan']) }}</span>
                                    <span class="mt-1 block text-base text-ink-70">Additional information</span>
                                </dt>
                                <dd class="mt-2 text-base">{{ $order->keterangan }}</dd>
                            </div>
                        @endif
                    @else
                        {{-- Konsultasi --}}
                        <div>
                            <dt>
                                <span class="block text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['topic']) }}</span>
                                <span class="mt-1 block text-base text-ink-70">Topic</span>
                            </dt>
                            <dd class="mt-2 text-base">{{ $order->topik ?? '—' }}</dd>
                        </div>

                        <div>
                            <dt>
                                <span class="block text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['preferredTime']) }}</span>
                                <span class="mt-1 block text-base text-ink-70">Preferred time</span>
                            </dt>
                            <dd class="mt-2 text-base">{{ $order->preferensi_waktu ?? '—' }}</dd>
                        </div>

                        @if ($order->keterangan)
                            <div class="sm:col-span-2">
                                <dt>
                                    <span class="block text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['keterangan']) }}</span>
                                    <span class="mt-1 block text-base text-ink-70">Additional information</span>
                                </dt>
                                <dd class="mt-2 text-base">{{ $order->keterangan }}</dd>
                            </div>
                        @endif
                    @endif

                    @if ($order->event_id && $order->event)
                        <div class="sm:col-span-2">
                            <dt>
                                <span class="block text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['linkedEvent']) }}</span>
                                <span class="mt-1 block text-base text-ink-70">Linked event</span>
                            </dt>
                            <dd class="mt-2">
                                <a href="{{ route('events.show', $order->event) }}" class="underline">
                                    {{ $order->event->nama_event }}
                                </a>
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>

            {{-- Block 3: Riwayat status --}}
            <section class="mt-8 border-b border-hairline pb-8">
                <h2 class="text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['statusHistory']) }}</h2>
                <p class="mt-1 text-base text-ink-70">Status history</p>

                @if ($history->isEmpty())
                    <div class="mt-6">
                        <p class="text-base text-ink-70">{{ tval($copy['noStatusChange']) }}</p>
                        <p class="mt-1 text-base text-ink-70">No status change yet.</p>
                    </div>
                @else
                    <ul class="mt-6">
                        @foreach ($history as $entry)
                            @php
                                $from = $entry->before_value[$statusKey] ?? '—';
                                $to = $entry->after_value[$statusKey] ?? '—';
                            @endphp
                            <li class="border-b border-hairline py-3">
                                <p class="text-[13px]">{{ $from }} → {{ $to }}</p>
                                <p class="mt-1 text-[13px]">
                                    {{ $actorNames[$entry->actor_id] ?? '—' }}
                                    · {{ $entry->timestamp->day }} {{ $monthLabels[$entry->timestamp->format('m')] }} {{ $entry->timestamp->year }} {{ $entry->timestamp->format('H.i') }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Block 4: Riwayat komunikasi --}}
            <section class="mt-8 border-b border-hairline pb-8">
                <h2 class="text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['commsHistory']) }}</h2>
                <p class="mt-1 text-base text-ink-70">Communication history</p>

                @if ($notes->isEmpty())
                    <div class="mt-6">
                        <p class="text-base text-ink-70">{{ tval($copy['noNotes']) }}</p>
                        <p class="mt-1 text-base text-ink-70">No notes yet.</p>
                    </div>
                @else
                    <ul class="mt-6">
                        @foreach ($notes as $note)
                            <li class="border-b border-hairline py-3">
                                <p class="text-[13px]">{{ $note->after_value['catatan'] }}</p>
                                <p class="mt-1 text-[13px]">
                                    {{ $actorNames[$note->actor_id] ?? '—' }}
                                    · {{ $note->timestamp->day }} {{ $monthLabels[$note->timestamp->format('m')] }} {{ $note->timestamp->year }} {{ $note->timestamp->format('H.i') }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Block 5: Action row + note form (only when canWrite) --}}
            @if ($canWrite)
                <section class="mt-8 border-b border-hairline pb-8">
                    <h2 class="text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['actions']) }}</h2>
                    <p class="mt-1 text-base text-ink-70">Actions</p>

                    {{-- The four decision buttons — each rendered only when its
                         precondition holds. --}}
                    @if ($canConfirm)
                        <div class="mt-6 border-b border-hairline pb-6">
                            <p class="text-base text-ink-70">{{ tval($copy['confirmBody']) }}</p>
                            <p class="mt-1 text-base text-ink-70">Confirm this request and proceed to preparation.</p>
                            <form method="POST" action="{{ route('inquiries.confirm', $order) }}" class="mt-4">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center justify-center border border-ink bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                >
                                    {{ tval($copy['confirmButton']) }}
                                </button>
                            </form>
                        </div>
                    @endif

                    @if ($canReject)
                        <div class="mt-6 border-b border-hairline pb-6">
                            <p class="text-base text-ink-70">{{ tval($copy['rejectBody']) }}</p>
                            <p class="mt-1 text-base text-ink-70">Refuse this request with a recorded reason.</p>

                            <form method="POST" action="{{ route('inquiries.reject', $order) }}" class="mt-4">
                                @csrf
                                <div>
                                    <label for="alasan_penolakan" class="block text-[13px] uppercase tracking-[0.14em]">
                                        Alasan Penolakan / Rejection reason
                                    </label>
                                    <textarea
                                        id="alasan_penolakan"
                                        name="alasan_penolakan"
                                        rows="3"
                                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                        placeholder="{{ tval($copy['rejectReasonPlaceholder']) }}"
                                    >{{ old('alasan_penolakan') }}</textarea>
                                    @if (session(('reject_order_failure_keys')))
                                        @php
                                            $english = App\Http\Requests\Order\RejectOrderRequest::englishMessages(session('reject_order_failure_keys', []));
                                        @endphp
                                        @foreach ($english['alasan_penolakan'] ?? [] as $enMsg)
                                            <p class="mt-1 text-[13px] text-ink-70">{{ $enMsg }}</p>
                                        @endforeach
                                    @endif
                                </div>
                                <button
                                    type="submit"
                                    class="mt-4 inline-flex min-h-[44px] items-center justify-center border border-rust px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust"
                                >
                                    {{ $locale === 'en' ? 'Reject' : 'Tolak' }}
                                </button>
                            </form>
                        </div>
                    @endif

                    @if ($canCreateEvent)
                        <div class="mt-6 border-b border-hairline pb-6">
                            <p class="text-base text-ink-70">{{ tval($copy['createEventBody']) }}</p>
                            <p class="mt-1 text-base text-ink-70">Create an event from this request. One request becomes one event only.</p>
                            <form method="POST" action="{{ route('inquiries.create-event', $order) }}" class="mt-4">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center justify-center border border-ink bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                >
                                    {{ tval($copy['createEventButton']) }}
                                </button>
                            </form>
                        </div>
                    @endif

                    @if ($canComplete)
                        <div class="mt-6 border-b border-hairline pb-6">
                            <p class="text-base text-ink-70">{{ tval($copy['completeBody']) }}</p>
                            <p class="mt-1 text-base text-ink-70">Mark this request as complete.</p>
                            <form method="POST" action="{{ route('inquiries.complete', $order) }}" class="mt-4">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center justify-center border border-ink bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                >
                                    {{ tval($copy['completeButton']) }}
                                </button>
                            </form>
                        </div>
                    @endif

                    {{-- If the order is rejected, show the rejection reason as info --}}
                    @if ($order->status->value === 'Ditolak' && $order->alasan_penolakan)
                        <div class="mt-6 border-b border-hairline pb-6">
                            <p class="text-[13px] uppercase tracking-[0.14em]">Alasan Penolakan / Rejection reason</p>
                            <p class="mt-2 text-base">{{ $order->alasan_penolakan }}</p>
                        </div>
                    @endif

                    {{-- The note form — always present under write access, any status --}}
                    <div class="mt-6">
                        <p class="text-base text-ink-70">{{ tval($copy['noteBody']) }}</p>
                        <p class="mt-1 text-base text-ink-70">Add an internal note to this request.</p>

                        <form method="POST" action="{{ route('inquiries.notes', $order) }}" class="mt-4">
                            @csrf
                            <div>
                                <label for="catatan" class="block text-[13px] uppercase tracking-[0.14em]">
                                    Catatan / Note
                                </label>
                                <textarea
                                    id="catatan"
                                    name="catatan"
                                    rows="3"
                                    class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                    placeholder="{{ tval($copy['notePlaceholder']) }}"
                                >{{ old('catatan') }}</textarea>
                                @if (session(('order_note_failure_keys')))
                                    @php
                                        $english = App\Http\Requests\Order\OrderNoteRequest::englishMessages(session('order_note_failure_keys', []));
                                    @endphp
                                    @foreach ($english['catatan'] ?? [] as $enMsg)
                                        <p class="mt-1 text-[13px] text-ink-70">{{ $enMsg }}</p>
                                    @endforeach
                                @endif
                            </div>
                            <button
                                type="submit"
                                class="mt-4 inline-flex min-h-[44px] items-center justify-center border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                                {{ $locale === 'en' ? 'Save note' : 'Simpan Catatan' }}
                            </button>
                        </form>
                    </div>
                </section>
            @endif

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ route('inquiries.index') }}" class="underline">{{ tval($copy['backToList']) }}</a>
            </p>
            <p class="mt-1 text-base text-ink-70">Back to the list</p>
        </main>
    </body>
</html>
