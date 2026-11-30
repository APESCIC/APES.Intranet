<x-layouts.app title="Add application" :subtitle="$vacancy->title">
    <form method="post" action="{{ route('hiring.applications.store', $vacancy) }}" class="sg-card max-w-2xl space-y-4 p-6">
        @csrf
        <div>
            <label class="block text-sm font-medium" for="name">Candidate name</label>
            <input id="name" class="sg-input mt-1 w-full" type="text" name="name" value="{{ old('name') }}" required maxlength="255">
            @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium" for="email">Email</label>
            <input id="email" class="sg-input mt-1 w-full" type="email" name="email" value="{{ old('email') }}" required maxlength="255">
            @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium" for="phone">Phone</label>
            <input id="phone" class="sg-input mt-1 w-full" type="tel" name="phone" value="{{ old('phone') }}" maxlength="50">
            @error('phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-2">
            <button class="sg-btn sg-btn-primary" type="submit">Save application</button>
            <a class="sg-btn sg-btn-secondary" href="{{ route('hiring.vacancies.show', $vacancy) }}">Cancel</a>
        </div>
    </form>
</x-layouts.app>