<x-layouts.app title="Legal register" subtitle="Contracts, MOUs and data-sharing agreements. Legal and admin only.">
    @if (session('status'))
        <p class="mb-4 text-sm text-sg-teal-dark" role="status">{{ session('status') }}</p>
    @endif

    <form method="post" action="{{ route('agreements.legal.store') }}" class="sg-card mb-6 grid max-w-3xl gap-4 p-6">
        @csrf
        <h2 class="sg-type-section font-semibold">Add entry</h2>
        <div>
            <label class="sg-label" for="legal-kind">Kind</label>
            <select id="legal-kind" name="kind" class="sg-input" required>
                @foreach ($kinds as $kind)
                    <option value="{{ $kind }}" @selected(old('kind') === $kind)>{{ str_replace('_', ' ', $kind) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="sg-label" for="legal-title">Title</label>
            <input id="legal-title" name="title" class="sg-input w-full" value="{{ old('title') }}" required maxlength="255">
        </div>
        <div>
            <label class="sg-label" for="legal-counterparty">Counterparty</label>
            <input id="legal-counterparty" name="counterparty" class="sg-input w-full" value="{{ old('counterparty') }}" maxlength="255">
        </div>
        <div>
            <label class="sg-label" for="legal-owner">Owner</label>
            <select id="legal-owner" name="owner_id" class="sg-input" required>
                @foreach ($owners as $owner)
                    <option value="{{ $owner->id }}" @selected((int) old('owner_id') === $owner->id)>{{ $owner->name }} ({{ $owner->email }})</option>
                @endforeach
            </select>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="sg-label" for="legal-starts">Starts</label>
                <input id="legal-starts" type="date" name="starts_on" class="sg-input" value="{{ old('starts_on') }}">
            </div>
            <div>
                <label class="sg-label" for="legal-ends">Ends</label>
                <input id="legal-ends" type="date" name="ends_on" class="sg-input" value="{{ old('ends_on') }}">
            </div>
        </div>
        <div>
            <label class="sg-label" for="legal-notes">Notes</label>
            <textarea id="legal-notes" name="notes" rows="3" class="sg-input w-full">{{ old('notes') }}</textarea>
        </div>
        <button class="sg-btn sg-btn-primary sg-btn-sm justify-self-start" type="submit">Save</button>
    </form>

    <section class="sg-card overflow-x-auto p-0" aria-labelledby="legal-register-heading">
        <h2 id="legal-register-heading" class="sr-only">Register</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-sg-border bg-sg-mist/40 text-sg-muted">
                <tr>
                    <th class="px-4 py-3 font-medium" scope="col">Title</th>
                    <th class="px-4 py-3 font-medium" scope="col">Kind</th>
                    <th class="px-4 py-3 font-medium" scope="col">Owner</th>
                    <th class="px-4 py-3 font-medium" scope="col">Ends</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $record)
                    <tr class="border-b border-sg-border/70" data-legal-record="{{ $record->id }}">
                        <td class="px-4 py-3 font-medium">{{ $record->title }}</td>
                        <td class="px-4 py-3">{{ str_replace('_', ' ', $record->kind) }}</td>
                        <td class="px-4 py-3">{{ $record->owner?->name }}</td>
                        <td class="px-4 py-3">{{ $record->ends_on?->format('d M Y') ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-6 text-sg-muted" colspan="4">No legal register entries yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="mt-4">{{ $records->links() }}</div>
</x-layouts.app>
