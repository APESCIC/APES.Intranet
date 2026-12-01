<x-layouts.app
    title="Organisation"
    subtitle="Admins only. Structure for teams, sites and membership. Roles stay separate."
>
    @if (session('status'))
        <p class="mb-4 rounded-sg-field bg-sg-ok-mist p-3 text-sg-ok" role="status">{{ session('status') }}</p>
    @endif

    <nav class="mb-6 flex flex-wrap gap-2" aria-label="Organisation unit types">
        @foreach ($types as $case)
            <a
                href="{{ route('admin.organisation.index', ['type' => $case->value]) }}"
                class="sg-btn sg-btn-sm {{ $type === $case ? 'sg-btn-primary' : 'sg-btn-secondary' }}"
                @if ($type === $case) aria-current="page" @endif
            >
                {{ $case->label() }}
                <span class="ms-1 text-xs opacity-80">({{ $counts[$case->value] ?? 0 }})</span>
            </a>
        @endforeach
    </nav>

    <section class="sg-card mb-6 max-w-3xl p-6" aria-labelledby="add-unit">
        <h2 id="add-unit" class="mb-3 font-serif text-lg font-semibold">Add {{ strtolower($type->label()) }}</h2>
        <form method="post" action="{{ route('admin.organisation.units.store') }}" class="grid gap-3 sm:grid-cols-2">
            @csrf
            <input type="hidden" name="type" value="{{ $type->value }}">
            <div class="sm:col-span-2">
                <label class="sg-label" for="name">Name</label>
                <input id="name" name="name" class="sg-input w-full" value="{{ old('name') }}" required maxlength="120">
                @error('name')
                    <p class="mt-1 text-sm text-sg-danger">{{ $message }}</p>
                @enderror
            </div>
            @if ($type->requiredParentType() !== null)
                <div>
                    <label class="sg-label" for="parent_id">{{ $type->requiredParentType()->label() }}</label>
                    <select id="parent_id" name="parent_id" class="sg-input w-full" required>
                        <option value="">Choose…</option>
                        @foreach ($parentOptions as $parent)
                            <option value="{{ $parent->id }}" @selected((string) old('parent_id') === (string) $parent->id)>{{ $parent->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            @if ($type === \App\Core\Organisation\OrganisationUnitType::Team)
                <div>
                    <label class="sg-label" for="usual_site_id">Usual site</label>
                    <select id="usual_site_id" name="usual_site_id" class="sg-input w-full">
                        <option value="">None</option>
                        @foreach ($siteOptions as $site)
                            <option value="{{ $site->id }}" @selected((string) old('usual_site_id') === (string) $site->id)>{{ $site->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="sg-label" for="default_rota_label">Default rota label</label>
                    <input id="default_rota_label" name="default_rota_label" class="sg-input w-full" value="{{ old('default_rota_label') }}" maxlength="120">
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-2 text-sm font-semibold">
                        <input type="checkbox" name="is_default_for_new_members" value="1" @checked(old('is_default_for_new_members'))>
                        Default for new members
                    </label>
                </div>
            @endif
            <div class="sm:col-span-2">
                <button type="submit" class="sg-btn sg-btn-primary sg-btn-sm">Add {{ strtolower($type->label()) }}</button>
            </div>
        </form>
    </section>

    <x-admin.table-card>
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="font-serif text-lg font-semibold">{{ $units->count() }} {{ strtolower($type->label()) }}{{ $units->count() === 1 ? '' : 's' }}</h2>
        </div>
        <table class="sg-table w-full text-left text-sm">
            <caption class="sr-only">{{ $type->label() }} list</caption>
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    @if ($type->requiredParentType() !== null)
                        <th scope="col">{{ $type->requiredParentType()->label() }}</th>
                    @endif
                    @if ($type === \App\Core\Organisation\OrganisationUnitType::Team)
                        <th scope="col">Usual site</th>
                        <th scope="col">Members</th>
                    @endif
                    <th scope="col">Active</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($units as $unit)
                    <tr>
                        <th scope="row" class="font-medium text-sg-ink">{{ $unit->name }}</th>
                        @if ($type->requiredParentType() !== null)
                            <td>{{ $unit->parent?->name ?? '—' }}</td>
                        @endif
                        @if ($type === \App\Core\Organisation\OrganisationUnitType::Team)
                            <td>{{ $unit->usualSite?->name ?? '—' }}</td>
                            <td>{{ $unit->openMemberships->count() }}</td>
                        @endif
                        <td>{{ $unit->active ? 'Yes' : 'No' }}</td>
                        <td>
                            <a class="sg-btn sg-btn-secondary sg-btn-sm" href="{{ route('admin.organisation.units.show', $unit) }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-sg-muted">None yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.table-card>
</x-layouts.app>
