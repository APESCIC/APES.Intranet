@php
    use App\Core\Organisation\OrganisationUnitType;
    $ancestry = collect($unit->ancestry())->pluck('name')->implode(' → ');
@endphp

<x-layouts.app
    title="{{ $unit->unitType()->label() }} · {{ $unit->name }}"
    subtitle="{{ $ancestry }}. Members can also belong to other teams."
>
    @if (session('status'))
        <p class="mb-4 rounded-sg-field bg-sg-ok-mist p-3 text-sg-ok" role="status">{{ session('status') }}</p>
    @endif

    <p class="mb-4">
        <a class="sg-btn sg-btn-secondary sg-btn-sm" href="{{ route('admin.organisation.index', ['type' => $unit->type]) }}">Back to list</a>
    </p>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="sg-card p-6" aria-labelledby="unit-details">
            <h2 id="unit-details" class="mb-3 font-serif text-lg font-semibold">Details</h2>
            <form method="post" action="{{ route('admin.organisation.units.update', $unit) }}" class="grid gap-3">
                @csrf
                @method('put')
                <div>
                    <label class="sg-label" for="name">Name</label>
                    <input id="name" name="name" class="sg-input w-full" value="{{ old('name', $unit->name) }}" required maxlength="120">
                    @error('name')
                        <p class="mt-1 text-sm text-sg-danger">{{ $message }}</p>
                    @enderror
                </div>
                @if ($unit->unitType()->requiredParentType() !== null)
                    <div>
                        <label class="sg-label" for="parent_id">{{ $unit->unitType()->requiredParentType()->label() }}</label>
                        <select id="parent_id" name="parent_id" class="sg-input w-full" required>
                            @foreach ($parentOptions as $parent)
                                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $unit->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if ($unit->unitType() === OrganisationUnitType::Team)
                    <div>
                        <label class="sg-label" for="usual_site_id">Usual site</label>
                        <select id="usual_site_id" name="usual_site_id" class="sg-input w-full">
                            <option value="">None</option>
                            @foreach ($siteOptions as $site)
                                <option value="{{ $site->id }}" @selected((string) old('usual_site_id', $unit->usual_site_id) === (string) $site->id)>{{ $site->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="sg-label" for="default_rota_label">Default rota label</label>
                        <input id="default_rota_label" name="default_rota_label" class="sg-input w-full" value="{{ old('default_rota_label', $unit->default_rota_label) }}" maxlength="120">
                        <p class="mt-1 text-xs text-sg-muted">Used for first sign-in auto-add to this team's usual-site rota roster.</p>
                    </div>
                    <label class="flex items-center gap-2 text-sm font-semibold">
                        <input type="checkbox" name="is_default_for_new_members" value="1" @checked(old('is_default_for_new_members', $unit->is_default_for_new_members))>
                        Default for new members on first sign-in
                    </label>
                @endif
                <label class="flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="active" value="1" @checked(old('active', $unit->active))>
                    Active
                </label>
                <div>
                    <button type="submit" class="sg-btn sg-btn-primary sg-btn-sm">Save</button>
                </div>
            </form>
        </section>

        @if ($unit->unitType() === OrganisationUnitType::Team)
            <section class="sg-card p-6" aria-labelledby="members-heading">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="members-heading" class="font-serif text-lg font-semibold">Members</h2>
                </div>

                <form method="post" action="{{ route('admin.organisation.units.members.store', $unit) }}" class="mb-4 grid gap-3 sm:grid-cols-[1fr_auto_auto] sm:items-end">
                    @csrf
                    <div>
                        <label class="sg-label" for="user_id">Add member</label>
                        <select id="user_id" name="user_id" class="sg-input w-full" required>
                            <option value="">Choose…</option>
                            @foreach ($memberCandidates as $person)
                                <option value="{{ $person->id }}">{{ $person->name }} ({{ $person->email }})</option>
                            @endforeach
                        </select>
                        @error('user_id')
                            <p class="mt-1 text-sm text-sg-danger">{{ $message }}</p>
                        @enderror
                    </div>
                    <label class="flex items-center gap-2 pb-2 text-sm font-semibold">
                        <input type="checkbox" name="is_primary" value="1">
                        Primary
                    </label>
                    <button type="submit" class="sg-btn sg-btn-primary sg-btn-sm">Add member</button>
                </form>

                <table class="sg-table w-full text-left text-sm">
                    <caption class="sr-only">Team members</caption>
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Primary?</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unit->openMemberships as $membership)
                            @php
                                $otherPrimary = $primaryByUser->get($membership->user_id);
                                $primaryLabel = $membership->is_primary
                                    ? 'Primary'
                                    : ($otherPrimary?->unit?->name ? 'Also '.$otherPrimary->unit->name.' (primary)' : 'Not primary');
                            @endphp
                            <tr>
                                <th scope="row" class="font-medium text-sg-ink">{{ $membership->user?->name }}</th>
                                <td>
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $membership->is_primary ? 'bg-sg-ok-mist text-sg-ok' : 'bg-sg-info-mist text-sg-ink' }}">
                                        {{ $primaryLabel }}
                                    </span>
                                </td>
                                <td class="space-x-2 whitespace-nowrap">
                                    @unless ($membership->is_primary)
                                        <form method="post" action="{{ route('admin.organisation.memberships.primary', $membership) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="sg-btn sg-btn-secondary sg-btn-sm">Make primary</button>
                                        </form>
                                    @endunless
                                    <form method="post" action="{{ route('admin.organisation.memberships.destroy', $membership) }}" class="inline">
                                        @csrf
                                        @method('delete')
                                        <button type="submit" class="sg-btn sg-btn-secondary sg-btn-sm">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-sg-muted">No members yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endif
    </div>
</x-layouts.app>
