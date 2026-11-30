<x-layouts.app title="Updates" subtitle="News and announcements for your role.">
    @if ($canPublish)
        <p class="mb-4"><a class="sg-btn sg-btn-primary sg-btn-sm" href="{{ route('communications.updates.create') }}">Write an update</a></p>
    @endif
    @if (filled($engageUrl) || count($newsroomItems) > 0)
        <section class="sg-card mb-6 p-5" aria-labelledby="external-updates-heading">
            <h2 id="external-updates-heading" class="font-serif text-lg font-semibold">Elsewhere</h2>
            <p class="mt-1 text-sm text-sg-muted">Public stories and community posts outside the intranet feed.</p>
            <ul class="mt-4 grid gap-3 text-sm">
                @if (filled($engageUrl))
                    <li>
                        <a class="sg-link font-medium" href="{{ $engageUrl }}" rel="noopener noreferrer" target="_blank">
                            APES Engage (Viva Engage)<span class="sr-only"> (opens in a new tab)</span>
                        </a>
                    </li>
                @endif
                @foreach ($newsroomItems as $item)
                    <li>
                        <a class="sg-link font-medium" href="{{ $item['url'] }}" rel="noopener noreferrer" target="_blank">
                            {{ $item['title'] }}<span class="sr-only"> (opens in a new tab)</span>
                        </a>
                        @if ($item['published_at'])
                            <span class="text-sg-muted"> · {{ $item['published_at']->timezone(config('app.timezone'))->format('j M Y') }} · APES Newsroom</span>
                        @else
                            <span class="text-sg-muted"> · APES Newsroom</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
    <ul class="grid gap-4">
        @forelse ($posts as $post)
            <li class="sg-card p-5">
                <h2 class="font-serif text-xl font-semibold">
                    <a href="{{ route('communications.updates.show', $post) }}">{{ $post->title }}</a>
                    @if ($post->pinned)<span class="text-sm text-sg-muted"> · Pinned</span>@endif
                </h2>
                <p class="mt-1 text-sm text-sg-muted">{{ $post->published_at?->timezone(config('app.timezone'))->format('j M Y') }} · {{ $post->author?->name }}</p>
            </li>
        @empty
            <li class="text-sg-muted">No updates yet.</li>
        @endforelse
    </ul>
</x-layouts.app>
