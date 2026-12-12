<section class="sg-card mb-6 p-6" aria-labelledby="rota-agenda-heading" data-rota-agenda-view>
    <h2 id="rota-agenda-heading" class="mb-3 font-serif text-xl font-semibold">Agenda</h2>
    <ul class="divide-y divide-sg-line">
        @forelse ($agenda as $shift)
            <li class="flex flex-wrap justify-between gap-2 py-3 text-sm">
                <span>
                    <span class="font-medium">{{ $shift->starts_at->format('D j M H:i') }}</span>
                    {{ $shift->role }}
                    @if ($shift->member)
                        · {{ $shift->member->name }}
                    @else
                        · Open
                    @endif
                </span>
                <span class="text-sg-muted">{{ $shift->ends_at->format('H:i') }}</span>
            </li>
        @empty
            <li class="py-3 text-sg-muted">No shifts in this week.</li>
        @endforelse
    </ul>
</section>