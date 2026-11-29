<x-layouts.app title="Sign agreement" subtitle="Review the wording, then confirm with your signature.">
    <div class="mx-auto max-w-3xl space-y-6">
        <section class="sg-card p-6" aria-labelledby="sign-title">
            <h2 id="sign-title" class="text-lg font-semibold">{{ $agreement->title }}</h2>
            <p class="mt-1 text-sm text-sg-muted">Version {{ $agreement->version_label }} — this wording is frozen for this signing request.</p>
            <div class="prose prose-sg mt-4 max-w-none border-t border-sg-border pt-4">
                {!! $bodyHtml !!}
            </div>
        </section>

        <form method="post" action="{{ route('agreements.sign.store', $agreement) }}" class="sg-card space-y-4 p-6">
            @csrf
            <fieldset class="grid gap-2" data-signature-field>
                <legend class="sg-label">Your signature</legend>
                <p class="text-sm text-sg-muted" id="signature-help">Draw with a finger, stylus or mouse, or type your full name below.</p>
                <canvas class="w-full max-w-md touch-none rounded-sg-field border border-sg-border bg-sg-white" width="600" height="200" data-signature-pad aria-hidden="true"></canvas>
                <input type="hidden" name="signature" data-signature-input value="{{ old('signature') }}">
                <div>
                    <button type="button" class="sg-btn sg-btn-ghost sg-btn-sm" data-signature-clear>Clear signature</button>
                </div>
                <label class="sg-label" for="signature_typed">Or type your full name</label>
                <input id="signature_typed" name="signature_typed" maxlength="200" class="sg-input w-full" value="{{ old('signature_typed') }}" aria-describedby="signature-help">
                @error('signature')<p class="mt-1 text-sm text-sg-danger">{{ $message }}</p>@enderror
                @error('signature_typed')<p class="mt-1 text-sm text-sg-danger">{{ $message }}</p>@enderror
            </fieldset>

            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="confirm" value="1" class="mt-1" @checked(old('confirm')) required>
                <span>I have read this agreement and confirm this is my signature.</span>
            </label>
            @error('confirm')<p class="text-sm text-sg-danger">{{ $message }}</p>@enderror

            <button type="submit" class="sg-btn sg-btn-primary">Sign agreement</button>
        </form>
    </div>
</x-layouts.app>
