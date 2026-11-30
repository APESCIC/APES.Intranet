<x-layouts.app title="Import applications" subtitle="MyAPES Recruitment">
    @if (session('import_result'))
        @php($result = session('import_result'))
        <div class="sg-card mb-6 p-4 text-sm" role="status">
            <p>Imported {{ $result['imported'] ?? 0 }} application(s); skipped {{ $result['skipped'] ?? 0 }}.</p>
        </div>
    @endif

    @if ($usingFixture)
        <p class="mb-6 text-sm text-sg-muted">No MyAPES API token is configured. Sync uses the local fixture for development.</p>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <form method="post" action="{{ route('hiring.import.sync') }}" class="sg-card space-y-4 p-6">
            @csrf
            <h2 class="text-lg font-semibold">Sync from MyAPES</h2>
            <p class="text-sm text-sg-muted">Pull applications from the recruitment API, or the fixture when no token is set.</p>
            <div>
                <label class="block text-sm font-medium" for="sync-vacancy">Default vacancy</label>
                <select id="sync-vacancy" class="sg-input mt-1 w-full" name="vacancy_id" required>
                    <option value="">Choose vacancy…</option>
                    @foreach ($vacancies as $vacancy)
                        <option value="{{ $vacancy->id }}" @selected(old('vacancy_id') == $vacancy->id)>{{ $vacancy->title }}</option>
                    @endforeach
                </select>
                @error('vacancy_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <button class="sg-btn sg-btn-primary" type="submit">Run sync</button>
        </form>

        <form method="post" action="{{ route('hiring.import.csv') }}" enctype="multipart/form-data" class="sg-card space-y-4 p-6">
            @csrf
            <h2 class="text-lg font-semibold">Upload CSV</h2>
            <p class="text-sm text-sg-muted">Columns: external_id, name, email, phone (optional), vacancy_id (optional).</p>
            <div>
                <label class="block text-sm font-medium" for="csv-vacancy">Default vacancy</label>
                <select id="csv-vacancy" class="sg-input mt-1 w-full" name="vacancy_id" required>
                    <option value="">Choose vacancy…</option>
                    @foreach ($vacancies as $vacancy)
                        <option value="{{ $vacancy->id }}">{{ $vacancy->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium" for="csv">CSV file</label>
                <input id="csv" class="sg-input mt-1 w-full" type="file" name="csv" accept=".csv,text/csv" required>
                @error('csv')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <button class="sg-btn sg-btn-primary" type="submit">Import CSV</button>
        </form>
    </div>

    <p class="mt-6">
        <a class="sg-btn sg-btn-secondary sg-btn-sm" href="{{ route('hiring.applications.index') }}">All applications</a>
    </p>
</x-layouts.app>