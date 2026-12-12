@php
    use Modules\Rota\Support\RotaCalendarContext;
    $baseQuery = $context->toQuery();
    $viewLink = fn (string $view) => route('rota.calendar', array_merge($baseQuery, ['view' => $view]));
    $layoutLink = fn (string $layout) => route('rota.calendar', array_merge($baseQuery, ['layout' => $layout]));
@endphp

<section class="sg-card mb-6 p-4" aria-label="Rota calendar" data-rota-calendar tabindex="-1">
    <div class="mb-4 flex flex-wrap items-center gap-2" role="tablist" aria-label="Calendar view">
        @foreach ([
            RotaCalendarContext::VIEW_WEEK => 'Week',
            RotaCalendarContext::VIEW_MONTH => 'Month',
            RotaCalendarContext::VIEW_DAY => 'Day',
            RotaCalendarContext::VIEW_AGENDA => 'Agenda',
        ] as $viewKey => $viewLabel)
            <a
                href="{{ $viewLink($viewKey) }}"
                role="tab"
                @class([
                    'sg-btn sg-btn-sm',
                    $context->view === $viewKey ? 'sg-btn-primary' : 'sg-btn-secondary',
                ])
                @if ($context->view === $viewKey) aria-current="page" @endif
                data-rota-view="{{ $viewKey }}"
            >{{ $viewLabel }}</a>
        @endforeach
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2" data-rota-date-changer>
        <a href="{{ route('rota.calendar', $navigation['prev']) }}" class="sg-btn sg-btn-secondary sg-btn-sm" data-rota-calendar-prev rel="prev">Previous</a>
        <a href="{{ route('rota.calendar', $navigation['today']) }}" class="sg-btn sg-btn-secondary sg-btn-sm" data-rota-calendar-today>Today</a>
        <a href="{{ route('rota.calendar', $navigation['next']) }}" class="sg-btn sg-btn-secondary sg-btn-sm" data-rota-calendar-next rel="next">Next</a>
        <span class="min-w-[10rem] font-medium" data-rota-calendar-label>{{ $navigation['label'] }}</span>
        <label class="sr-only" for="rota-date-picker">Jump to date</label>
        <input
            id="rota-date-picker"
            type="date"
            class="sg-input sg-btn-sm"
            value="{{ $context->anchorDate->toDateString() }}"
            data-rota-date-picker
        >
        @if ($context->view === RotaCalendarContext::VIEW_WEEK)
            <label class="sr-only" for="rota-week-picker">Jump to week</label>
            <input
                id="rota-week-picker"
                type="week"
                class="sg-input sg-btn-sm"
                value="{{ $context->weekStart()->format('o-\WW') }}"
                data-rota-week-picker
            >
        @endif
    </div>

    @if ($canEdit ?? false)
        <div class="mb-4 flex flex-wrap items-end gap-3" data-rota-filter-bar>
            <form method="get" action="{{ route('rota.calendar') }}" class="flex flex-wrap items-end gap-2">
                <input type="hidden" name="site" value="{{ $site->id }}">
                <input type="hidden" name="view" value="{{ $context->view }}">
                <input type="hidden" name="date" value="{{ $context->anchorDate->toDateString() }}">
                <input type="hidden" name="layout" value="{{ $context->layout }}">
                <div>
                    <label class="sg-label" for="rota-filter-division">Division</label>
                    <select id="rota-filter-division" name="division" class="sg-input">
                        <option value="">All</option>
                        @foreach ($orgOptions['divisions'] ?? [] as $unit)
                            <option value="{{ $unit->id }}" @selected(($context->orgFilters['division'] ?? null) == $unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="sg-label" for="rota-filter-department">Department</label>
                    <select id="rota-filter-department" name="department" class="sg-input">
                        <option value="">All</option>
                        @foreach ($orgOptions['departments'] ?? [] as $unit)
                            <option value="{{ $unit->id }}" @selected(($context->orgFilters['department'] ?? null) == $unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="sg-label" for="rota-filter-team">Team</label>
                    <select id="rota-filter-team" name="team" class="sg-input">
                        <option value="">All</option>
                        @foreach ($orgOptions['teams'] ?? [] as $unit)
                            <option value="{{ $unit->id }}" @selected(($context->orgFilters['team'] ?? null) == $unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="sg-label" for="rota-filter-site">Site</label>
                    <select id="rota-filter-site" name="org_site" class="sg-input">
                        <option value="">All</option>
                        @foreach ($orgOptions['sites'] ?? [] as $unit)
                            <option value="{{ $unit->id }}" @selected(($context->orgFilters['org_site'] ?? null) == $unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="sg-label" for="rota-filter-location">Internal location</label>
                    <select id="rota-filter-location" name="internal_location" class="sg-input">
                        <option value="">All</option>
                        @foreach ($orgOptions['internal_locations'] ?? [] as $unit)
                            <option value="{{ $unit->id }}" @selected(($context->orgFilters['internal_location'] ?? null) == $unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="sg-btn sg-btn-secondary sg-btn-sm">Apply filters</button>
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Week layout">
            <span class="text-sm text-sg-muted">Layout</span>
            @foreach ([
                RotaCalendarContext::LAYOUT_PERSON => 'By person',
                RotaCalendarContext::LAYOUT_TEAM => 'By team',
                RotaCalendarContext::LAYOUT_LOCATION => 'By location',
            ] as $layoutKey => $layoutLabel)
                <a
                    href="{{ $layoutLink($layoutKey) }}"
                    @class([
                        'sg-btn sg-btn-sm',
                        $context->layout === $layoutKey ? 'sg-btn-primary' : 'sg-btn-secondary',
                    ])
                    data-rota-layout="{{ $layoutKey }}"
                >{{ $layoutLabel }}</a>
            @endforeach
        </div>

        @if (($week ?? null) && ! ($context->view === RotaCalendarContext::VIEW_WEEK))
            <div class="mb-4 flex flex-wrap items-center gap-2" data-rota-week-quick-actions>
                @include('rota::rota.partials.rota-archive-controls', ['week' => $week, 'archivedWeek' => null])
            </div>
        @endif
    @endif

    <div
        class="sr-only"
        data-rota-calendar-keyboard
        data-rota-prev-url="{{ route('rota.calendar', $navigation['prev']) }}"
        data-rota-next-url="{{ route('rota.calendar', $navigation['next']) }}"
        data-rota-today-url="{{ route('rota.calendar', $navigation['today']) }}"
    ></div>
</section>

<style>
    [data-rota-calendar] :focus-visible,
    [data-rota-filter-bar] :focus-visible {
        outline: 2px solid var(--sg-teal, #0d9488);
        outline-offset: 2px;
    }
</style>

<script>
    (() => {
        const root = document.querySelector('[data-rota-calendar]');
        if (!root) return;

        const keyboard = root.querySelector('[data-rota-calendar-keyboard]');
        const prevUrl = keyboard?.getAttribute('data-rota-prev-url');
        const nextUrl = keyboard?.getAttribute('data-rota-next-url');
        const todayUrl = keyboard?.getAttribute('data-rota-today-url');

        const datePicker = root.querySelector('[data-rota-date-picker]');
        const weekPicker = root.querySelector('[data-rota-week-picker]');

        const jump = (url) => { if (url) window.location.assign(url); };

        datePicker?.addEventListener('change', () => {
            const url = new URL(window.location.href);
            url.searchParams.set('date', datePicker.value);
            jump(url.toString());
        });

        weekPicker?.addEventListener('change', () => {
            const match = /^(\d{4})-W(\d{2})$/.exec(weekPicker.value || '');
            if (!match) return;
            const year = Number(match[1]);
            const week = Number(match[2]);
            const jan4 = new Date(Date.UTC(year, 0, 4));
            const day = jan4.getUTCDay() || 7;
            const monday = new Date(jan4);
            monday.setUTCDate(jan4.getUTCDate() - day + 1 + (week - 1) * 7);
            const url = new URL(window.location.href);
            url.searchParams.set('date', monday.toISOString().slice(0, 10));
            jump(url.toString());
        });

        root.addEventListener('keydown', (event) => {
            if (event.target instanceof HTMLInputElement || event.target instanceof HTMLSelectElement || event.target instanceof HTMLTextAreaElement) {
                return;
            }
            if (event.key === 'ArrowLeft' && prevUrl) {
                event.preventDefault();
                jump(prevUrl);
            }
            if (event.key === 'ArrowRight' && nextUrl) {
                event.preventDefault();
                jump(nextUrl);
            }
            if (event.key === 't' || event.key === 'T') {
                if (todayUrl) {
                    event.preventDefault();
                    jump(todayUrl);
                }
            }
        });
    })();
</script>