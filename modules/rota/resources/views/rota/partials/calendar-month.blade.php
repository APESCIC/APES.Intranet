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

    @php
        $monthWeeks = collect($month['weeks'] ?? [])->sortBy(fn ($w) => $w->week_start->toDateString())->values();
        $weekOptions = $monthWeeks->map(fn ($w) => [
            'id' => $w->id,
            'value' => $w->week_start->toDateString(),
            'label' => 'Week of '.$w->week_start->format('j F Y').' ('.ucfirst($w->status).')',
            'summary' => \Modules\Rota\Support\RotaArchiveSummary::forWeek($w)['sentence'],
        ]);
    @endphp

    @if (($canEdit ?? false) && $weekOptions->isNotEmpty())
        <section class="mb-6 rounded-sg-field border border-sg-line p-4" aria-labelledby="rota-month-archive-heading" data-rota-month-archive>
            <h3 id="rota-month-archive-heading" class="font-semibold">Archive weeks</h3>
            <p class="mt-1 text-sm text-sg-muted">Archive one week, a contiguous range of weeks, or (management and HR only) the whole site rota.</p>

            <div class="mt-4 space-y-4">
                @foreach ($weekOptions as $option)
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-sg-line pb-3 last:border-b-0">
                        <p class="text-sm">{{ $option['label'] }}</p>
                        <button
                            type="button"
                            class="sg-btn sg-btn-ghost sg-btn-sm text-sg-error"
                            data-rota-month-archive-one
                            data-archive-url="{{ route('rota.weeks.archive', $option['id']) }}"
                            data-archive-summary="{{ $option['summary'] }}"
                        >
                            Archive week
                        </button>
                    </div>
                @endforeach

                <form method="post" action="{{ route('rota.weeks.archive-range') }}" class="grid gap-3 sm:grid-cols-3 items-end" data-rota-month-archive-range>
                    @csrf
                    <input type="hidden" name="site_id" value="{{ $site->id }}">
                    <input type="hidden" name="confirm" value="1">
                    <div>
                        <label class="sg-label" for="rota-archive-from">From week</label>
                        <select id="rota-archive-from" name="from_week" class="sg-input" required>
                            @foreach ($weekOptions as $option)
                                <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="sg-label" for="rota-archive-to">To week</label>
                        <select id="rota-archive-to" name="to_week" class="sg-input" required>
                            @foreach ($weekOptions as $option)
                                <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="sg-btn sg-btn-secondary sg-btn-sm text-sg-error">Archive week range</button>
                </form>

                @if ($canArchiveSite ?? false)
                    <form method="post" action="{{ route('rota.weeks.archive-site') }}" class="mt-2" data-rota-month-archive-site>
                        @csrf
                        <input type="hidden" name="site_id" value="{{ $site->id }}">
                        <input type="hidden" name="confirm" value="1">
                        <button type="submit" class="sg-btn sg-btn-secondary sg-btn-sm text-sg-error">Archive whole site rota</button>
                    </form>
                @endif
            </div>
        </section>

        <dialog id="rota-month-archive-dialog" class="sg-card max-w-lg w-full border border-sg-line p-0 backdrop:bg-black/40" aria-labelledby="rota-month-archive-title" data-rota-month-archive-dialog>
            <form method="post" action="" class="p-6" data-rota-month-archive-form>
                @csrf
                <h3 id="rota-month-archive-title" class="font-serif text-lg font-semibold">Archive rota week</h3>
                <p class="mt-3 text-sm" data-rota-month-archive-summary></p>
                <input type="hidden" name="confirm" value="1">
                <div class="mt-6 flex flex-wrap gap-2">
                    <button type="submit" class="sg-btn sg-btn-primary sg-btn-sm">Archive this week</button>
                    <button type="button" class="sg-btn sg-btn-secondary sg-btn-sm" data-rota-month-archive-cancel>Cancel</button>
                </div>
            </form>
        </dialog>

        <script>
            (() => {
                const dialog = document.querySelector('[data-rota-month-archive-dialog]');
                const form = document.querySelector('[data-rota-month-archive-form]');
                const summary = document.querySelector('[data-rota-month-archive-summary]');
                const cancel = document.querySelector('[data-rota-month-archive-cancel]');
                if (!dialog || !form) {
                    return;
                }

                document.querySelectorAll('[data-rota-month-archive-one]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        form.action = btn.getAttribute('data-archive-url') ?? '';
                        if (summary) {
                            summary.textContent = btn.getAttribute('data-archive-summary') ?? '';
                        }
                        dialog.showModal();
                        form.querySelector('button[type="submit"]')?.focus();
                    });
                });

                cancel?.addEventListener('click', () => dialog.close());
            })();
        </script>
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