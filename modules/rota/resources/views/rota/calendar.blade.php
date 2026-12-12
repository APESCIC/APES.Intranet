@php
    use Modules\Rota\Support\RotaCalendarContext;
    $week = $weekPayload['week'] ?? null;
    $statusLabel = $week ? ucfirst($week->status) : 'No rota week yet';
@endphp

<x-layouts.app
    :title="'Rota: '.$site->name"
    :subtitle="$navigation['label'].' · '.$statusLabel"
>
    @include('rota::rota.nav')
    @include('operations::partials.flash')

    @if ($sites->count() > 1)
        <div class="mb-4">
            <label class="sg-label" for="rota-site-switch">Site</label>
            <select id="rota-site-switch" class="sg-input max-w-md" onchange="if (this.value) window.location.assign(this.value)">
                @foreach ($sites as $option)
                    @php
                        $url = route('rota.calendar', array_merge($context->toQuery(), ['site' => $option->id]));
                    @endphp
                    <option value="{{ $url }}" @selected($option->id === $site->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </div>
    @endif

    @include('rota::rota.partials.calendar-chrome')

    @if ($context->view === RotaCalendarContext::VIEW_MONTH && $month)
        @include('rota::rota.partials.calendar-month')
    @elseif ($context->view === RotaCalendarContext::VIEW_DAY && $dayGrid)
        @include('rota::rota.partials.calendar-day', compact('dayGrid', 'claimAccess', 'pendingClaimShiftIds'))
    @elseif ($context->view === RotaCalendarContext::VIEW_AGENDA && $agenda !== null)
        @include('rota::rota.partials.calendar-agenda')
    @elseif ($context->view === RotaCalendarContext::VIEW_WEEK && $weekPayload)
        @include('rota::rota.partials.week-workspace', $weekPayload + [
            'canEdit' => $canEdit,
            'claimAccess' => $claimAccess,
            'pendingClaimShiftIds' => $pendingClaimShiftIds,
        ])
    @elseif ($week === null)
        <p class="sg-card p-6 text-sg-muted">No rota week exists for this period yet.</p>
    @endif
</x-layouts.app>