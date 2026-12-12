<?php

namespace Modules\Rota\Navigation;

use App\Core\Access\AccessMatrix;
use App\Core\Modules\BelongsToModule;
use App\Core\Navigation\MenuContributor;
use App\Core\Navigation\MenuMode;
use App\Core\Navigation\NavGroup;
use App\Core\Navigation\NavItem;
use App\Models\User;
use Modules\Rota\RotaPermissions;

final class RotaMenuContributor implements BelongsToModule, MenuContributor
{
    public function moduleSlug(): string
    {
        return 'rota';
    }

    public function groups(User $user, MenuMode $mode): array
    {
        if ($mode === MenuMode::Admin) {
            return [
                new NavGroup('admin-rota', 'Rota', [
                    NavItem::route(
                        'rota-week',
                        'Rota',
                        'calendar-clock',
                        RotaPermissions::MANAGE,
                        'rota.index',
                        'rota.*',
                        'rota',
                        'This week\'s person-by-day rota',
                    ),
                ], icon: 'calendar-clock'),
            ];
        }

        return [
            new NavGroup('rota', 'Rota', [
                NavItem::route('rota-home', 'Rota', 'calendar-clock', AccessMatrix::INTRANET_ACCESS, 'rota.index', 'rota.*', 'rota'),
            ], icon: 'calendar-clock'),
        ];
    }
}
