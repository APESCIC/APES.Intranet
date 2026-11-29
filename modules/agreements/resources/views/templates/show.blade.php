<x-layouts.app :title="$template->title" subtitle="Version history for {{ $template->member_type }} members.">
    <p class="mb-4">
        <a class="sg-link" href="{{ route('agreements.templates.index') }}">All templates</a>
        ·
        <a class="sg-link" href="{{ route('agreements.templates.create-version', $template) }}">Publish new version</a>
    </p>

    <section class="space-y-4" aria-labelledby="versions-heading">
        <h2 id="versions-heading" class="text-lg font-semibold text-sg-ink">Published versions</h2>
        @forelse ($versions as $version)
            <article class="sg-card" id="version-{{ $version->id }}">
                <header class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
                    <h3 class="font-semibold text-sg-ink">{{ $version->version_label }}</h3>
                    <p class="text-sm text-sg-muted">
                        Published {{ $version->published_at->format('d M Y H:i') }}
                        @if ($version->createdBy)
                            by {{ $version->createdBy->name }}
                        @endif
                    </p>
                </header>
                @if ($version->change_note)
                    <p class="mb-3 text-sm text-sg-muted"><strong>Change note:</strong> {{ $version->change_note }}</p>
                @endif
                <div class="tiptap-prose max-w-none text-sm">{!! $version->body_html !!}</div>
            </article>
        @empty
            <p class="text-sg-muted">No versions published yet.</p>
        @endforelse
    </section>
</x-layouts.app>