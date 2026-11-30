<x-layouts.app :title="$vacancy->title" subtitle="Vacancy detail and applications.">
    <div class="mb-6 flex flex-wrap gap-2">
        <a class="sg-btn sg-btn-secondary sg-btn-sm" href="{{ route('hiring.vacancies.index') }}">All vacancies</a>
        @if ($vacancy->isOpen())
            <a class="sg-btn sg-btn-primary sg-btn-sm" href="{{ route('hiring.applications.create', $vacancy) }}">Add application</a>
            <form method="post" action="{{ route('hiring.vacancies.close', $vacancy) }}" class="inline">
                @csrf
                <button class="sg-btn sg-btn-secondary sg-btn-sm" type="submit">Close vacancy</button>
            </form>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="sg-card p-6">
            <dl class="space-y-2 text-sm">
                <div><dt class="text-sg-muted">Type</dt><dd class="font-medium">{{ $roleTypes[$vacancy->role_type] ?? $vacancy->role_type }}</dd></div>
                <div><dt class="text-sg-muted">Status</dt><dd class="font-medium">{{ $statuses[$vacancy->status] ?? $vacancy->status }}</dd></div>
                @if ($vacancy->closes_on)
                    <div><dt class="text-sg-muted">Closes on</dt><dd>{{ $vacancy->closes_on->format('j F Y') }}</dd></div>
                @endif
            </dl>
            @if ($vacancy->description)
                <div class="prose prose-sm mt-4 max-w-none text-sg-ink">{{ nl2br(e($vacancy->description)) }}</div>
            @endif
        </section>

        <section class="sg-card overflow-x-auto p-0" aria-labelledby="vacancy-apps">
            <h2 id="vacancy-apps" class="border-b border-sg-border px-4 py-3 text-sm font-medium">Applications</h2>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-sg-border bg-sg-mist/40 text-sg-muted">
                    <tr>
                        <th class="px-4 py-3 font-medium" scope="col">Candidate</th>
                        <th class="px-4 py-3 font-medium" scope="col">Stage</th>
                        <th class="px-4 py-3 font-medium" scope="col"><span class="sr-only">Open</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vacancy->applications as $application)
                        <tr class="border-b border-sg-border/70">
                            <td class="px-4 py-3 font-medium">{{ $application->candidate->name }}</td>
                            <td class="px-4 py-3">{{ $stages[$application->stage] ?? $application->stage }}</td>
                            <td class="px-4 py-3 text-right">
                                <a class="sg-btn sg-btn-secondary sg-btn-sm" href="{{ route('hiring.applications.show', $application) }}">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-6 text-sg-muted" colspan="3">No applications for this vacancy.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</x-layouts.app>