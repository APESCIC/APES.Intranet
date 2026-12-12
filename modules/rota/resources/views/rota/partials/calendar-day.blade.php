<section class="sg-card mb-6 p-6" aria-labelledby="rota-day-heading" data-rota-day-only-view>
    <style>
        @media (max-width: 24.375rem) {
            [data-rota-day-only-view] [data-rota-claim] {
                width: 100%;
            }
            [data-rota-day-only-view] [data-rota-claim] .sg-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
    <h2 id="rota-day-heading" class="mb-3 font-serif text-xl font-semibold">{{ $dayGrid['date']->format('l j F Y') }}</h2>
    <ul class="divide-y divide-sg-line">
        @forelse ($dayGrid['rows'] as $row)
            @if (($row['shifts'] ?? []) === [])
                @continue
            @endif
            <li class="py-3">
                <h3 class="font-semibold">{{ $row['label'] }}</h3>
                <ul class="mt-2 space-y-2">
                    @foreach ($row['shifts'] as $shift)
                        <li class="rounded-sg-field border border-sg-line p-3 text-sm" data-shift="{{ $shift->id }}">
                            <span class="font-medium">{{ $shift->role }}</span>
                            <span class="text-sg-muted">
                                · {{ $shift->starts_at->format('H:i') }}–{{ $shift->ends_at->format('H:i') }}
                            </span>
                            @if ($shift->isOpen())
                                @include('rota::rota.partials.shift-claim', ['shift' => $shift])
                            @endif
                        </li>
                    @endforeach
                </ul>
            </li>
        @empty
            <li class="py-3 text-sg-muted">No shifts for this day.</li>
        @endforelse
    </ul>
    <p class="mt-3 text-sm text-sg-muted">Day total: {{ $dayGrid['day_hours_label'] }}</p>
</section>