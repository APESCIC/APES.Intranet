<?php

namespace Modules\Rota\Dashboard;

use App\Core\AdminDashboard\AdminDashboardCardContributor;
use App\Core\Modules\BelongsToModule;
use App\Models\User;
use Modules\Rota\Models\Shift;
use Modules\Rota\RotaPermissions;

final class RotaAdminDashboardCards implements AdminDashboardCardContributor, BelongsToModule
{
    public function moduleSlug(): string
    {
        return 'rota';
    }

    public function cards(User $user): array
    {
        if (! $user->can(RotaPermissions::MANAGE)) {
            return [];
        }

        $todayShifts = Shift::query()
            ->published()
            ->whereDate('starts_at', now()->toDateString())
            ->get();
        $open = $todayShifts->filter(fn (Shift $shift) => $shift->isOpen())->count();
        $total = $todayShifts->count();

        $body = $total === 0
            ? 'No published shifts for today.'
            : $total.' published today'
                .($open > 0 ? ', '.$open.' still open.' : ', all covered.');

        return [[
            'key' => 'rota-admin-cover',
            'title' => 'Rota cover today',
            'body' => $body,
            'href' => route('rota.index'),
            'permission' => RotaPermissions::MANAGE,
            'module' => 'rota',
            'icon' => 'calendar-days',
            'group' => 'rota',
            'group_heading' => 'Rota',
            'tone' => $open > 0 ? 'warn' : null,
        ]];
    }
}
