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

    @include('rota::rota.partials.calendar-chrome', [
        'week' => $week,
        'canEdit' => $canEdit,
        'canArchiveSite' => $canArchiveSite ?? false,
    ])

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
        <section class="sg-card mb-6 p-6 space-y-4" data-rota-missing-week>
            <p class="text-sg-muted">No rota week exists for this period yet.</p>
            @include('rota::rota.partials.rota-archive-controls', [
                'week' => null,
                'archivedWeek' => $archivedWeek ?? null,
                'canEdit' => $canEdit,
            ])
            @if ($canEdit)
                <form method="post" action="{{ route('rota.weeks.store') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <input type="hidden" name="site_id" value="{{ $site->id }}">
                    <input type="hidden" name="week_of" value="{{ $context->weekStart()->toDateString() }}">
                    <button type="submit" class="sg-btn sg-btn-primary sg-btn-sm">Create draft week</button>
                </form>
            @endif
        </section>
    @endif
</x-layouts.app>