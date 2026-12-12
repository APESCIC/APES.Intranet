<x-layouts.app :title="$roster->displayName()" subtitle="Add or remove people for this site's rota.">
    @include('rota::rota.nav')

    @if (session('status'))
        <p class="mb-4 text-sm text-sg-ok" role="status">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div class="mb-4 text-sm text-sg-danger" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="sg-panel p-6 mb-6">
        <h2 class="text-lg font-semibold">On the roster</h2>
        <x-operations::table-scroll label="People on this roster" class="mt-4">
            <table class="sg-table w-full">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Added</th>
                        <th scope="col">Source</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roster->activeMembers as $row)
                        <tr>
                            <td>{{ $row->user->name }}</td>
                            <td>{{ $row->added_at->format('j M Y') }}</td>
                            <td>{{ $row->auto_added ? 'Auto-added on first sign-in' : 'Added by manager' }}</td>
                            <td>
                                <form
                                    method="post"
                                    action="{{ route('rota.rosters.members.destroy', [$roster, $row]) }}"
                                    class="inline"
                                    onsubmit="return confirm('Remove {{ $row->user->name }} from this roster? They will not be auto-added again.');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="confirm" value="1">
                                    <button type="submit" class="sg-btn sg-btn-ghost sg-btn-sm text-sg-error">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-sg-muted">Nobody on this roster yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-operations::table-scroll>
    </section>

    <section class="sg-panel p-6 mb-6">
        <h2 class="text-lg font-semibold">Add someone</h2>
        @if ($candidates->isEmpty())
            <p class="mt-2 text-sm text-sg-muted">Everyone in your directory scope is already on this roster.</p>
        @else
            <ul class="mt-4 divide-y divide-sg-border">
                @foreach ($candidates as $person)
                    <li class="py-3 flex flex-wrap items-center justify-between gap-2">
                        <span>{{ $person->name }} <span class="text-sg-muted text-sm">{{ $person->job_title }}</span></span>
                        <form method="post" action="{{ route('rota.rosters.members.store', $roster) }}">
                            @csrf
                            <input type="hidden" name="user_id" value="{{ $person->id }}">
                            <button type="submit" class="sg-btn sg-btn-primary sg-btn-sm">Add</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($roster->members->isNotEmpty())
        <section class="sg-panel p-6">
            <h2 class="text-lg font-semibold">Recently removed</h2>
            <p class="mt-1 text-sm text-sg-muted">Removals are kept for GDPR accountability and follow the same retention as other rota working-time records.</p>
            <x-operations::table-scroll label="Recently removed from this roster" class="mt-4">
                <table class="sg-table w-full">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Removed</th>
                            <th scope="col">Removed by</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($roster->members as $row)
                            <tr>
                                <td>{{ $row->user->name }}</td>
                                <td>{{ $row->removed_at?->format('j M Y') }}</td>
                                <td>{{ $row->removedBy?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-operations::table-scroll>
        </section>
    @endif
</x-layouts.app>