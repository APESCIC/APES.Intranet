@php
    use Modules\Rota\Support\ShiftClaimAccess;
    /** @var ShiftClaimAccess $claimAccess */
    $pending = ($pendingClaimShiftIds ?? collect())->contains($shift->id);
    $canClaim = $shift->isOpen()
        && ! $pending
        && $claimAccess->canClaim(auth()->user(), $shift);
@endphp
@if ($shift->isOpen())
    <div class="rota-shift-claim mt-2" data-rota-shift-claim>
        @if ($pending)
            <span class="sg-badge" data-rota-claim-pending>Claim waiting for approval</span>
        @elseif ($canClaim)
            <form
                method="post"
                action="{{ route('rota.claim', $shift) }}"
                class="flex flex-wrap items-center gap-2"
                data-rota-claim-form
                data-rota-claim
            >
                @csrf
                <button type="submit" class="sg-btn sg-btn-primary sg-btn-sm">
                    Claim<span class="sr-only"> {{ $shift->label() }}</span>
                </button>
            </form>
        @endif
    </div>
@endif