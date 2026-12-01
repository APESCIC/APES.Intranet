@php
    use Modules\Operations\OperationsPermissions;

    $user = auth()->user();
    $canManageRota = $user->can(OperationsPermissions::ROTA_MANAGE);
    $skipWeekRedirect = request()->boolean('skip_week_redirect');
    $onIndex = request()->routeIs('operations.rota.index');
    $onWeekShow = request()->routeIs('operations.rota.weeks.show');
    $onThisWeek = $canManageRota && ($onWeekShow || ($onIndex && ! $skipWeekRedirect));
    $onMyShifts = $onIndex && ($skipWeekRedirect || ! $canManageRota);
@endphp
<nav class="mb-6 flex flex-wrap gap-2" aria-label="Rota">
    @if ($canManageRota)
        <a
            href="{{ route('operations.rota.index') }}"
            @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => $onThisWeek, 'sg-btn-secondary' => ! $onThisWeek])
            @if ($onThisWeek) aria-current="page" @endif
        >This week</a>
        <a
            href="{{ route('operations.rota.index', ['skip_week_redirect' => 1]) }}"
            @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => $onMyShifts, 'sg-btn-secondary' => ! $onMyShifts])
            @if ($onMyShifts) aria-current="page" @endif
        >My shifts</a>
        <a
            href="{{ route('operations.rota.templates.index') }}"
            @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => request()->routeIs('operations.rota.templates.*'), 'sg-btn-secondary' => ! request()->routeIs('operations.rota.templates.*')])
            @if (request()->routeIs('operations.rota.templates.*')) aria-current="page" @endif
        >Shift templates</a>
    @else
        <a
            href="{{ route('operations.rota.index') }}"
            @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => $onMyShifts, 'sg-btn-secondary' => ! $onMyShifts])
            @if ($onMyShifts) aria-current="page" @endif
        >My shifts</a>
    @endif
    <a
        href="{{ route('operations.rota.open') }}"
        @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => request()->routeIs('operations.rota.open'), 'sg-btn-secondary' => ! request()->routeIs('operations.rota.open')])
        @if (request()->routeIs('operations.rota.open')) aria-current="page" @endif
    >Open shifts</a>
    <a
        href="{{ route('operations.rota.requests.index') }}"
        @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => request()->routeIs('operations.rota.requests.*') || request()->routeIs('operations.rota.swap.*'), 'sg-btn-secondary' => ! request()->routeIs('operations.rota.requests.*') && ! request()->routeIs('operations.rota.swap.*')])
        @if (request()->routeIs('operations.rota.requests.*') || request()->routeIs('operations.rota.swap.*')) aria-current="page" @endif
    >Claims and swaps</a>
    <a
        href="{{ route('operations.rota.availability.index') }}"
        @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => request()->routeIs('operations.rota.availability.*'), 'sg-btn-secondary' => ! request()->routeIs('operations.rota.availability.*')])
        @if (request()->routeIs('operations.rota.availability.*')) aria-current="page" @endif
    >My unavailability</a>
</nav>