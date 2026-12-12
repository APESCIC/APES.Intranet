<x-layouts.app title="Rota rosters" subtitle="People who may be scheduled at each site.">
    @include('rota::rota.nav')

    @if (session('status'))
        <p class="mb-4 text-sm text-sg-ok" role="status">{{ session('status') }}</p>
    @endif

    <section class="sg-panel p-6">
        <h2 class="text-lg font-semibold">Choose a roster</h2>
        <ul class="mt-4 divide-y divide-sg-border">
            @forelse ($rosters as $roster)
                <li class="py-3 flex flex-wrap items-center justify-between gap-2">
                    <span>{{ $roster->displayName() }} <span class="text-sg-muted text-sm">({{ $roster->organisationUnit?->name }})</span></span>
                    <a class="sg-btn sg-btn-secondary sg-btn-sm" href="{{ route('rota.rosters.show', $roster) }}">Open roster</a>
                </li>
            @empty
                <li class="py-3 text-sg-muted">No rosters you can manage yet.</li>
            @endforelse
        </ul>
    </section>
</x-layouts.app>