<x-layouts.app title="Vacancies" subtitle="Open roles and hiring pipeline.">
    <div class="mb-6 flex flex-wrap gap-2">
        <a class="sg-btn sg-btn-primary sg-btn-sm" href="{{ route('hiring.vacancies.create') }}">New vacancy</a>
        <a class="sg-btn sg-btn-secondary sg-btn-sm" href="{{ route('hiring.applications.index') }}">All applications</a>
    </div>

    <section class="sg-card overflow-x-auto p-0" aria-labelledby="vacancy-list">
        <h2 id="vacancy-list" class="sr-only">Vacancies</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-sg-border bg-sg-mist/40 text-sg-muted">
                <tr>
                    <th class="px-4 py-3 font-medium" scope="col">Title</th>
                    <th class="px-4 py-3 font-medium" scope="col">Type</th>
                    <th class="px-4 py-3 font-medium" scope="col">Status</th>
                    <th class="px-4 py-3 font-medium" scope="col">Applications</th>
                    <th class="px-4 py-3 font-medium" scope="col"><span class="sr-only">Open</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vacancies as $vacancy)
                    <tr class="border-b border-sg-border/70">
                        <td class="px-4 py-3 font-medium">{{ $vacancy->title }}</td>
                        <td class="px-4 py-3">{{ $roleTypes[$vacancy->role_type] ?? $vacancy->role_type }}</td>
                        <td class="px-4 py-3">{{ $statuses[$vacancy->status] ?? $vacancy->status }}</td>
                        <td class="px-4 py-3">{{ $vacancy->applications_count }}</td>
                        <td class="px-4 py-3 text-right">
                            <a class="sg-btn sg-btn-secondary sg-btn-sm" href="{{ route('hiring.vacancies.show', $vacancy) }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-6 text-sg-muted" colspan="5">No vacancies yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="mt-4">{{ $vacancies->links() }}</div>
</x-layouts.app>