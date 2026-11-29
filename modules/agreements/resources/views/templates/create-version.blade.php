<x-layouts.app :title="'New version — '.$template->title" subtitle="Members who already signed stay on the version they signed.">
    <p class="mb-4">
        <a class="sg-link" href="{{ route('agreements.templates.show', $template) }}">Back to version history</a>
    </p>

    <form method="post" action="{{ route('agreements.templates.store-version', $template) }}" class="max-w-3xl space-y-4">
        @csrf
        <x-editor.tiptap
            name="body"
            label="Agreement text"
            :value="old('body', $latest?->body_html ?? '<p></p>')"
            required
        />
        <div>
            <label class="sg-label" for="change_note">Change note</label>
            <textarea id="change_note" name="change_note" class="sg-input w-full" rows="3" placeholder="What changed in this version?">{{ old('change_note') }}</textarea>
        </div>
        <button type="submit" class="sg-btn sg-btn-primary">Publish version</button>
    </form>
</x-layouts.app>