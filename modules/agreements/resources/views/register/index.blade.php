<x-layouts.app title="Agreements register" subtitle="Legal and admin only. Every open is audited.">
    <form method="get" action="{{ route('agreements.register.index') }}" class="mb-6 flex flex-wrap items-end gap-3" role="search">
        <div>
            <label class="sg-label" for="agreements-q">Search</label>
            <input id="agreements-q" class="sg-input" type="search" name="q" value="{{ $q }}" placeholder="Member, type or title">
        </div>
        <div>
            <label class="sg-label" for="agreements-status">Status</label>
            <select id="agreements-status" class="sg-input" name="status">
                <option value="">All statuses</option>
                @foreach ($statuses as $value)
                    <option value="{{ $value }}" @selected($status === $value)>{{ str_replace('_', ' ', $value) }}</option>
                @endforeach
            </select>
        </div>
        <button class="sg-btn sg-btn-secondary sg-btn-sm" type="submit">Filter</button>
        <a class="sg-btn sg-btn-ghost sg-btn-sm" href="{{ route('agreements.register.export', request()->query()) }}">Export CSV</a>
        <a class="sg-btn sg-btn-primary sg-btn-sm" href="{{ route('agreements.signing.create') }}">Send for signing</a>
    </form>

    <section class="sg-card overflow-x-auto p-0" aria-labelledby="agreements-heading">
        <h2 id="agreements-heading" class="sr-only">Agreements</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-sg-border bg-sg-mist/40 text-sg-muted">
                <tr>
                    <th class="px-4 py-3 font-medium" scope="col">Member</th>
                    <th class="px-4 py-3 font-medium" scope="col">Type</th>
                    <th class="px-4 py-3 font-medium" scope="col">Title</th>
                    <th class="px-4 py-3 font-medium" scope="col">Status</th>
                    <th class="px-4 py-3 font-medium" scope="col">Version</th>
                    <th class="px-4 py-3 font-medium" scope="col">Ends</th>
                    <th class="px-4 py-3 font-medium" scope="col">Signed PDF</th>
                    <th class="px-4 py-3 font-medium" scope="col">Audit</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($agreements as $agreement)
                    <tr @class(['border-b border-sg-border/70', 'bg-sg-danger/5' => $agreement->isExpired()]) data-agreement="{{ $agreement->id }}" @if ($agreement->isExpired()) data-expired="1" @endif>
                        <td class="px-4 py-3 font-medium">{{ $agreement->user?->name }}</td>
                        <td class="px-4 py-3">{{ $agreement->type }}</td>
                        <td class="px-4 py-3">{{ $agreement->title }}</td>
                        <td class="px-4 py-3">
                            {{ str_replace('_', ' ', $agreement->status) }}
                            @if ($agreement->isExpired())
                                <span class="ml-2 inline-flex rounded bg-sg-danger/15 px-2 py-0.5 text-xs font-medium text-sg-danger">Expired</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $agreement->version_label ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $agreement->ends_on?->format('d M Y') ?: '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($agreement->hasStoredPdf())
                                <a class="sg-link" href="{{ route('agreements.files.pdf', $agreement) }}">View PDF</a>
                            @elseif ($agreement->status === 'signed')
                                <span class="text-sg-muted">Not yet stored</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($agreement->hasAuditEvidence())
                                <a class="sg-link" href="{{ route('agreements.files.audit', $agreement) }}">Evidence</a>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-6 text-sg-muted" colspan="8">No agreements matched.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="mt-4">{{ $agreements->links() }}</div>
</x-layouts.app>
