<x-layouts.app :title="$definition['title']" subtitle="Options and settings for this part of the intranet.">
    <nav class="mb-4 text-sm" aria-label="Back">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" class="text-brand underline">← Back</a>
    </nav>

    <section class="sg-card p-6" aria-labelledby="module-options-heading" data-staff-module-options-hub data-staff-module-options-area="{{ $area }}">
        <h1 id="module-options-heading" class="font-serif text-xl font-semibold">{{ $definition['title'] }}</h1>
        <p class="mt-2 text-sm text-sg-muted">{{ $definition['intro'] }}</p>

        <ul class="mt-6 grid gap-3" role="list">
            @foreach ($definition['items'] as $item)
                <li>
                    <a
                        href="{{ route($item['route']) }}"
                        class="block rounded-sg-field border border-sg-line px-4 py-3 text-brand underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
                        data-staff-module-options-item
                    >
                        <span class="font-medium text-sg-ink">{{ $item['label'] }}</span>
                        <span class="mt-1 block text-sm font-normal text-sg-muted no-underline">{{ $item['description'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
</x-layouts.app>