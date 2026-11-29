<x-layouts.app title="Send for signing" subtitle="Create a signing request for a member and a frozen template version.">
    <form method="post" action="{{ route('agreements.signing.store') }}" class="sg-card mx-auto max-w-2xl space-y-4 p-6">
        @csrf
        <div>
            <label class="sg-label" for="signing-member">Member</label>
            <select id="signing-member" name="user_id" class="sg-input w-full" required>
                <option value="">Choose a member</option>
                @foreach ($members as $member)
                    <option value="{{ $member->id }}" @selected((string) old('user_id') === (string) $member->id)>{{ $member->name }} ({{ $member->email }})</option>
                @endforeach
            </select>
            @error('user_id')<p class="mt-1 text-sm text-sg-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="sg-label" for="signing-version">Template version</label>
            <select id="signing-version" name="template_version_id" class="sg-input w-full" required>
                <option value="">Choose a published version</option>
                @foreach ($versions as $version)
                    <option value="{{ $version->id }}" @selected((string) old('template_version_id') === (string) $version->id)>
                        {{ $version->template?->title }} — {{ $version->version_label }}
                    </option>
                @endforeach
            </select>
            @error('template_version_id')<p class="mt-1 text-sm text-sg-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="sg-label" for="signing-title">Title (optional)</label>
            <input id="signing-title" name="title" class="sg-input w-full" value="{{ old('title') }}" maxlength="255">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="sg-label" for="signing-starts">Starts on</label>
                <input id="signing-starts" type="date" name="starts_on" class="sg-input w-full" value="{{ old('starts_on') }}">
            </div>
            <div>
                <label class="sg-label" for="signing-ends">Ends on</label>
                <input id="signing-ends" type="date" name="ends_on" class="sg-input w-full" value="{{ old('ends_on') }}">
            </div>
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="sg-btn sg-btn-primary">Send for signing</button>
            <a class="sg-btn sg-btn-ghost" href="{{ route('agreements.register.index') }}">Cancel</a>
        </div>
    </form>
</x-layouts.app>
