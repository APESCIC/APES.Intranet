@php
    use Modules\Rota\Support\RotaArchiveSummary;

    $archiveSummary = ($week ?? null) ? RotaArchiveSummary::forWeek($week) : null;
    $restoreSummary = ($archivedWeek ?? null) ? RotaArchiveSummary::forWeek($archivedWeek) : null;
@endphp

@if (($canEdit ?? false) && $archiveSummary)
    <button
        type="button"
        class="sg-btn sg-btn-secondary sg-btn-sm text-sg-error"
        data-rota-archive-open
        aria-haspopup="dialog"
        aria-controls="rota-archive-dialog"
    >
        Archive this week
    </button>

    <dialog
        id="rota-archive-dialog"
        class="sg-card max-w-lg w-full border border-sg-line p-0 backdrop:bg-black/40"
        data-rota-archive-dialog
        aria-labelledby="rota-archive-title"
    >
        <form method="post" action="{{ route('rota.weeks.archive', $week) }}" class="p-6">
            @csrf
            <h3 id="rota-archive-title" class="font-serif text-lg font-semibold">Archive rota week</h3>
            <p class="mt-3 text-sm" data-rota-archive-summary>
                {{ $archiveSummary['sentence'] }}
            </p>
            <p class="mt-2 text-sm text-sg-muted">
                Archived weeks are kept for the same retention period as other rota working-time records. You can restore within {{ (int) config('intranet.retention.rota.restore_days', 14) }} days.
            </p>
            <input type="hidden" name="confirm" value="1">
            <div class="mt-6 flex flex-wrap gap-2">
                <button type="submit" class="sg-btn sg-btn-primary sg-btn-sm" data-rota-archive-submit>
                    Archive this week
                </button>
                <button type="button" class="sg-btn sg-btn-secondary sg-btn-sm" data-rota-archive-cancel>Cancel</button>
            </div>
        </form>
    </dialog>
@endif

@if (($canEdit ?? false) && $restoreSummary && $archivedWeek?->canRestore())
    <div class="rounded-sg-field border border-sg-line p-4" data-rota-restore-panel>
        <h3 class="font-semibold">Archived week</h3>
        <p class="mt-1 text-sm text-sg-muted">{{ $restoreSummary['sentence'] }}</p>
        <form method="post" action="{{ route('rota.weeks.restore', $archivedWeek) }}" class="mt-3">
            @csrf
            <input type="hidden" name="confirm" value="1">
            <button type="submit" class="sg-btn sg-btn-secondary sg-btn-sm">Restore this week</button>
        </form>
    </div>
@endif

@if (($canEdit ?? false) && ($archivedWeek ?? null) && ! $archivedWeek->canRestore())
    <p class="text-sm text-sg-muted" role="status" data-rota-restore-expired>
        A rota for this week was archived and can no longer be restored ({{ (int) config('intranet.retention.rota.restore_days', 14) }}-day limit).
    </p>
@endif

<script>
    (() => {
        const openBtn = document.querySelector('[data-rota-archive-open]');
        const dialog = document.querySelector('[data-rota-archive-dialog]');
        const cancelBtn = document.querySelector('[data-rota-archive-cancel]');
        if (!openBtn || !dialog) {
            return;
        }

        const openDialog = () => {
            openBtn.setAttribute('data-rota-archive-open', 'true');
            dialog.showModal();
            dialog.querySelector('[data-rota-archive-submit]')?.focus();
        };

        openBtn.addEventListener('click', openDialog);
        cancelBtn?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => openBtn.focus());
    })();
</script>