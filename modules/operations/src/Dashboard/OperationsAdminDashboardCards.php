<?php

namespace Modules\Operations\Dashboard;

use App\Core\Access\AccessMatrix;
use App\Core\AdminDashboard\AdminDashboardCardContributor;
use App\Core\Modules\BelongsToModule;
use App\Models\User;
use Modules\Operations\Models\ClockRecord;

final class OperationsAdminDashboardCards implements AdminDashboardCardContributor, BelongsToModule
{
    public function moduleSlug(): string
    {
        return 'operations';
    }

    public function cards(User $user): array
    {
        if (! $user->can(AccessMatrix::INTRANET_ACCESS)) {
            return [];
        }

        $clockedIn = ClockRecord::query()->whereNull('clock_out_at')->count();

        return [[
            'key' => 'operations-admin-clocked-in',
            'title' => 'Clocked in now',
            'body' => $clockedIn === 0
                ? 'Nobody is clocked in right now.'
                : trans_choice(':count person is clocked in.|:count people are clocked in.', $clockedIn),
            'href' => route('operations.clock.team'),
            'permission' => AccessMatrix::INTRANET_ACCESS,
            'module' => 'operations',
            'icon' => 'clock',
            'group' => 'operations',
            'group_heading' => 'Operations',
        ]];
    }
}
