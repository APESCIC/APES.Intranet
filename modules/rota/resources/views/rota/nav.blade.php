@php
    use Modules\Rota\RotaPermissions;

    $user = auth()->user();
    $canManageRota = $user->can(RotaPermissions::MANAGE);
    $skipWeekRedirect = request()->boolean('skip_week_redirect');
    $onIndex = request()->routeIs('rota.index');
    $onWeekShow = request()->routeIs('rota.weeks.show');
    $onThisWeek = $canManageRota && ($onWeekShow || ($onIndex && ! $skipWeekRedirect));
    $onMyShifts = $onIndex && ($skipWeekRedirect || ! $canManageRota);
@endphp
<nav class="mb-6 flex flex-wrap gap-2" aria-label="Rota">
    @if ($canManageRota)
        <a
            href="{{ route('rota.index') }}"
            @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => $onThisWeek, 'sg-btn-secondary' => ! $onThisWeek])
            @if ($onThisWeek) aria-current="page" @endif
        >This week</a>
        <a
            href="{{ route('rota.index', ['skip_week_redirect' => 1]) }}"
            @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => $onMyShifts, 'sg-btn-secondary' => ! $onMyShifts])
            @if ($onMyShifts) aria-current="page" @endif
        >My shifts</a>
        <a
            href="{{ route('rota.templates.index') }}"
            @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => request()->routeIs('rota.templates.*'), 'sg-btn-secondary' => ! request()->routeIs('rota.templates.*')])
            @if (request()->routeIs('rota.templates.*')) aria-current="page" @endif
        >Shift templates</a>
        <a
            href="{{ route('rota.rosters.index') }}"
            @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => request()->routeIs('rota.rosters.*'), 'sg-btn-secondary' => ! request()->routeIs('rota.rosters.*')])
            @if (request()->routeIs('rota.rosters.*')) aria-current="page" @endif
        >Rosters</a>
    @else
        <a
            href="{{ route('rota.index') }}"
            @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => $onMyShifts, 'sg-btn-secondary' => ! $onMyShifts])
            @if ($onMyShifts) aria-current="page" @endif
        >My shifts</a>
    @endif
    <a
        href="{{ route('rota.open') }}"
        @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => request()->routeIs('rota.open'), 'sg-btn-secondary' => ! request()->routeIs('rota.open')])
        @if (request()->routeIs('rota.open')) aria-current="page" @endif
    >Open shifts</a>
    <a
        href="{{ route('rota.requests.index') }}"
        @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => request()->routeIs('rota.requests.*') || request()->routeIs('rota.swap.*'), 'sg-btn-secondary' => ! request()->routeIs('rota.requests.*') && ! request()->routeIs('rota.swap.*')])
        @if (request()->routeIs('rota.requests.*') || request()->routeIs('rota.swap.*')) aria-current="page" @endif
    >Claims and swaps</a>
    <a
        href="{{ route('rota.availability.index') }}"
        @class(['sg-btn sg-btn-sm', 'sg-btn-primary' => request()->routeIs('rota.availability.*'), 'sg-btn-secondary' => ! request()->routeIs('rota.availability.*')])
        @if (request()->routeIs('rota.availability.*')) aria-current="page" @endif
    >My unavailability</a>
</nav>