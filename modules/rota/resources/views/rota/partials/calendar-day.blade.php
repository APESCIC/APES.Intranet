<section class="sg-card mb-6 p-6" aria-labelledby="rota-day-heading" data-rota-day-only-view>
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
                        <li class="text-sm">{{ $shift->role }} · {{ $shift->starts_at->format('H:i') }}–{{ $shift->ends_at->format('H:i') }}</li>
                    @endforeach
                </ul>
            </li>
        @empty
            <li class="py-3 text-sg-muted">No shifts for this day.</li>
        @endforelse
    </ul>
    <p class="mt-3 text-sm text-sg-muted">Day total: {{ $dayGrid['day_hours_label'] }}</p>
</section>