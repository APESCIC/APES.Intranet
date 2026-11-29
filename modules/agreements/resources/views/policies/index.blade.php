<x-layouts.app title="Official policies" subtitle="Policy files on the private Cloudron store. Legal and admin only.">
    @if ($canManage)
        <form method="post" action="{{ route('agreements.policies.store') }}" enctype="multipart/form-data" class="sg-card mb-6 max-w-xl space-y-4 p-6">
            @csrf
            <h2 class="text-base font-semibold">Upload a policy file</h2>
            <div>
                <label class="sg-label" for="policy-title">Title</label>
                <input id="policy-title" name="title" class="sg-input w-full" value="{{ old('title') }}" required maxlength="255">
                @error('title')<p class="mt-1 text-sm text-sg-danger">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="sg-label" for="policy-file">File</label>
                <input id="policy-file" type="file" name="file" class="sg-input w-full" required accept=".pdf,.doc,.docx,.odt,.txt">
                @error('file')<p class="mt-1 text-sm text-sg-danger">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="sg-btn sg-btn-primary">Upload</button>
        </form>
    @endif

    <section class="sg-card overflow-x-auto p-0" aria-labelledby="policies-heading">
        <h2 id="policies-heading" class="sr-only">Current official policies</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-sg-border bg-sg-mist/40 text-sg-muted">
                <tr>
                    <th class="px-4 py-3 font-medium" scope="col">Title</th>
                    <th class="px-4 py-3 font-medium" scope="col">File</th>
                    <th class="px-4 py-3 font-medium" scope="col">Uploaded by</th>
                    <th class="px-4 py-3 font-medium" scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($files as $file)
                    <tr class="border-b border-sg-border/70" data-policy="{{ $file->id }}">
                        <td class="px-4 py-3 font-medium">{{ $file->title }}</td>
                        <td class="px-4 py-3">{{ $file->original_name }}</td>
                        <td class="px-4 py-3">{{ $file->uploadedBy?->name ?: '—' }}</td>
                        <td class="px-4 py-3">
                            <a class="sg-link" href="{{ route('agreements.policies.download', $file) }}">Download</a>
                            @if ($canManage)
                                <form method="post" action="{{ route('agreements.policies.replace', $file) }}" enctype="multipart/form-data" class="ml-3 inline-flex items-center gap-2">
                                    @csrf
                                    <input type="file" name="file" class="sg-input" required accept=".pdf,.doc,.docx,.odt,.txt" aria-label="Replace {{ $file->title }}">
                                    <button type="submit" class="sg-link">Replace</button>
                                </form>
                                <form method="post" action="{{ route('agreements.policies.withdraw', $file) }}" class="ml-3 inline">
                                    @csrf
                                    <button type="submit" class="sg-link">Withdraw</button>
                                </form>
                            @endif

                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-6 text-sg-muted" colspan="4">No official policy files yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-layouts.app>
