@php
    use Modules\Rota\Support\RotaCalendarContext;
@endphp

<section class="sg-card mb-6 p-6" aria-labelledby="rota-month-heading" data-rota-month-view>
    <h2 id="rota-month-heading" class="mb-3 font-serif text-xl font-semibold">Month</h2>
    <p class="mb-3 text-sm text-sg-muted">Each week keeps its own draft or published status. Publish applies to one week only.</p>

    @if ($publishWeek && ($canEdit ?? false))
        <form method="post" action="{{ route('rota.weeks.publish', $publishWeek) }}" class="mb-4" data-rota-month-publish data-rota-publish-week-id="{{ $publishWeek->id }}">
            @csrf
            <button type="submit" class="sg-btn sg-btn-primary sg-btn-sm">
                Publish week of {{ $publishWeek->week_start->format('j F Y') }}
            </button>
            <span class="ml-2 text-sm text-sg-muted">Status: {{ ucfirst($publishWeek->status) }}</span>
        </form>
    @endif

    <table class="sg-table w-full" data-rota-month-grid>
        <thead>
            <tr>
                @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                    <th scope="col">{{ $weekday }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach (collect($month['cells'])->chunk(7) as $weekRow)
                <tr>
                    @foreach ($weekRow as $cell)
                        @php
                            $dayUrl = route('rota.calendar', array_merge($context->toQuery(), [
                                'view' => RotaCalendarContext::VIEW_DAY,
                                'date' => $cell['date']->toDateString(),
                            ]));
                        @endphp
                        <td @class(['align-top p-2', 'text-sg-muted' => ! $cell['in_month']])>
                            <a href="{{ $dayUrl }}" class="block rounded-sg-field p-1 hover:bg-sg-mist focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--sg-teal,#0d9488)]">
                                <span class="font-medium">{{ $cell['date']->format('j') }}</span>
                                @if ($cell['shift_count'] > 0)
                                    <span class="block text-xs text-sg-muted">{{ $cell['shift_count'] }} {{ str('shift')->plural($cell['shift_count']) }}</span>
                                @endif
                                @if ($cell['week'])
                                    <span class="mt-1 block text-xs sg-badge sg-badge--neutral">{{ ucfirst($cell['week']->status) }}</span>
                                @endif
                            </a>
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</section>