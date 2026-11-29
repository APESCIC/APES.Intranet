<x-layouts.app title="My agreements" subtitle="Agreements that apply to you.">
    <section class="sg-card overflow-x-auto p-0" aria-labelledby="my-agreements">
        <h2 id="my-agreements" class="sr-only">My agreements</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-sg-border bg-sg-mist/40 text-sg-muted">
                <tr>
                    <th class="px-4 py-3 font-medium" scope="col">Title</th>
                    <th class="px-4 py-3 font-medium" scope="col">Type</th>
                    <th class="px-4 py-3 font-medium" scope="col">Status</th>
                    <th class="px-4 py-3 font-medium" scope="col">Ends</th>
                    <th class="px-4 py-3 font-medium" scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($agreements as $agreement)
                    <tr @class(['border-b border-sg-border/70']) @if ($agreement->isExpired()) data-expired="1" @endif>
                        <td class="px-4 py-3 font-medium">{{ $agreement->title }}</td>
                        <td class="px-4 py-3">{{ $agreement->type }}</td>
                        <td class="px-4 py-3">
                            {{ str_replace('_', ' ', $agreement->status) }}
                            @if ($agreement->isExpired())
                                <span class="ml-2 text-xs font-medium text-sg-danger">Expired</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $agreement->ends_on?->format('d M Y') ?: '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($agreement->status === 'pending_signature')
                                <a class="sg-link" href="{{ route('agreements.sign.show', $agreement) }}">Sign now</a>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-6 text-sg-muted" colspan="5">You have no agreements yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="mt-4">{{ $agreements->links() }}</div>
</x-layouts.app>
