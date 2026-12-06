{{-- The Owner's audit log results: the empty states and the rows (concept/
     08-reports-audit.md:96-115). Rendered by the full page and by the filter
     form's fragment swap — both pass the same `$paginator`, `$filters` and
     copy. --}}

@if ($paginator->isEmpty())
    @if ($paginator->currentPage() > $paginator->lastPage() && $paginator->total() > 0)
        {{-- Laravel does not clamp `?page=`: a page past the last
             yields an empty page although the log still holds
             rows. Saying "no records" there would be a lie, so
             the screen names the real condition. --}}
        <div class="py-16">
            <p class="text-base text-ink-70">{{ tval($copy['no_page']) }}</p>
            <p class="mt-4">
                <a href="{{ $paginator->url($paginator->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ tval($copy['last_page']) }}
                </a>
            </p>
        </div>
    @elseif (! $filters->isActive())
        {{-- A log that holds nothing at all says one thing, and a
             log whose filter matched nothing says the other. The
             filter object decides which — the view never compares
             a message string. --}}
        <div class="py-16">
            <p class="text-base text-ink-70">{{ tval($copy['empty']) }}</p>
        </div>
    @else
        <div class="py-16">
            <p class="text-base text-ink-70">{{ tval($copy['empty_filtered']) }}</p>
        </div>
    @endif
@else
    <div class="overflow-x-auto">
    <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Audit log' : 'Log audit' }}">
        <thead>
            <tr class="border-b border-hairline">
                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Time' : 'Waktu' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Actor' : 'Aktor' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Entity' : 'Entitas' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Before value' : 'Nilai sebelum' }}</th>
                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'After value' : 'Nilai sesudah' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($paginator as $row)
                @php
                    // The actor's name comes from the map the report
                    // preloaded: the model has no `actor()`
                    // relation, and the log must describe the act
                    // even when the account is gone.
                    $actor = $actors->get($row->actor_id);
                @endphp
                <tr class="border-b border-hairline">
                    <td class="py-3 pr-4 text-right text-[13px] tabular-nums">
                        {{ $row->timestamp->day }} {{ $monthLabels[$row->timestamp->format('m')] }} {{ $row->timestamp->year }}, {{ $row->timestamp->format('H:i:s') }}
                    </td>
                    <td class="py-3 pr-4 text-[13px]">
                        #{{ $row->actor_id }} — {{ $actor?->nama ?? '—' }}
                        <span class="mt-1 block text-base text-ink-70">{{ tval($roleLabels[$row->actor_role->value]) }}</span>
                    </td>
                    <td class="py-3 pr-4 text-[13px]">{{ tval($actionLabels[$row->action]) }}</td>
                    <td class="py-3 pr-4 text-[13px]">
                        {{ tval($entityLabels[$row->entity]) }}@if ($row->entity_id !== null) #{{ $row->entity_id }}@endif
                    </td>
                    <td class="py-3 pr-4 text-[13px]">
                        @include('reports.partials.audit-values', ['values' => $row->before_value])
                    </td>
                    <td class="py-3 text-[13px]">
                        @include('reports.partials.audit-values', ['values' => $row->after_value])
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>

    <x-pagination :paginator="$paginator" />
@endif
