<x-layouts.app title="Applications" subtitle="Hiring pipeline across all vacancies.">
    <form method="get" action="{{ route('hiring.applications.index') }}" class="mb-6 flex flex-wrap gap-2">
        <label class="sr-only" for="stage-filter">Stage</label>
        <select id="stage-filter" class="sg-input" name="stage" onchange="this.form.submit()">
            <option value="">All stages</option>
            @foreach ($stages as $value => $label)
                <option value="{{ $value }}" @selected($currentStage === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <a class="sg-btn sg-btn-secondary sg-btn-sm" href="{{ route('hiring.vacancies.index') }}">Vacancies</a>
    </form>

    <section class="sg-card overflow-x-auto p-0" aria-labelledby="app-list">
        <h2 id="app-list" class="sr-only">Applications</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-sg-border bg-sg-mist/40 text-sg-muted">
                <tr>
                    <th class="px-4 py-3 font-medium" scope="col">Candidate</th>
                    <th class="px-4 py-3 font-medium" scope="col">Vacancy</th>
                    <th class="px-4 py-3 font-medium" scope="col">Stage</th>
                    <th class="px-4 py-3 font-medium" scope="col"><span class="sr-only">Open</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $application)
                    <tr class="border-b border-sg-border/70">
                        <td class="px-4 py-3 font-medium">{{ $application->candidate->name }}</td>
                        <td class="px-4 py-3">{{ $application->vacancy->title }}</td>
                        <td class="px-4 py-3">{{ $stages[$application->stage] ?? $application->stage }}</td>
                        <td class="px-4 py-3 text-right">
                            <a class="sg-btn sg-btn-secondary sg-btn-sm" href="{{ route('hiring.applications.show', $application) }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-6 text-sg-muted" colspan="4">No applications matched.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="mt-4">{{ $applications->links() }}</div>
</x-layouts.app>