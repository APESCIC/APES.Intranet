<x-layouts.app title="New vacancy" subtitle="Add an open role.">
    <form method="post" action="{{ route('hiring.vacancies.store') }}" class="sg-card max-w-2xl space-y-4 p-6">
        @csrf
        <div>
            <label class="block text-sm font-medium" for="title">Title</label>
            <input id="title" class="sg-input mt-1 w-full" type="text" name="title" value="{{ old('title') }}" required maxlength="255">
            @error('title')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium" for="role_type">Role type</label>
            <select id="role_type" class="sg-input mt-1 w-full" name="role_type" required>
                @foreach ($roleTypes as $value => $label)
                    <option value="{{ $value }}" @selected(old('role_type', 'staff') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('role_type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium" for="description">Description</label>
            <textarea id="description" class="sg-input mt-1 w-full" name="description" rows="6">{{ old('description') }}</textarea>
            @error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium" for="closes_on">Closes on</label>
            <input id="closes_on" class="sg-input mt-1 w-full" type="date" name="closes_on" value="{{ old('closes_on') }}">
            @error('closes_on')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-2">
            <button class="sg-btn sg-btn-primary" type="submit">Create vacancy</button>
            <a class="sg-btn sg-btn-secondary" href="{{ route('hiring.vacancies.index') }}">Cancel</a>
        </div>
    </form>
</x-layouts.app>