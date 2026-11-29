<x-layouts.app title="Agreement templates" subtitle="Legal and admin only. Each new version is frozen for members who already signed.">
    <p class="mb-4 text-sm text-sg-muted">Templates are grouped by member type. Publishing a new version does not change agreements that members have already signed.</p>

    <section class="sg-card overflow-x-auto p-0" aria-labelledby="templates-heading">
        <h2 id="templates-heading" class="sr-only">Templates</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-sg-border bg-sg-mist/40 text-sg-muted">
                <tr>
                    <th class="px-4 py-3 font-medium" scope="col">Member type</th>
                    <th class="px-4 py-3 font-medium" scope="col">Title</th>
                    <th class="px-4 py-3 font-medium" scope="col">Latest version</th>
                    <th class="px-4 py-3 font-medium" scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($templates as $template)
                    <tr class="border-b border-sg-border/70">
                        <td class="px-4 py-3 font-medium">{{ $template->member_type }}</td>
                        <td class="px-4 py-3">{{ $template->title }}</td>
                        <td class="px-4 py-3">{{ $template->latestVersion?->version_label ?: '—' }}</td>
                        <td class="px-4 py-3">
                            <a class="sg-link" href="{{ route('agreements.templates.show', $template) }}">Version history</a>
                            ·
                            <a class="sg-link" href="{{ route('agreements.templates.create-version', $template) }}">New version</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-6 text-sg-muted" colspan="4">No templates yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-layouts.app>