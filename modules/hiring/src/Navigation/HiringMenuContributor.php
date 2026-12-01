<?php

namespace Modules\Hiring\Navigation;

use App\Core\Modules\BelongsToModule;
use App\Core\Navigation\MenuContributor;
use App\Core\Navigation\MenuMode;
use App\Core\Navigation\NavGroup;
use App\Core\Navigation\NavItem;
use App\Models\User;
use Modules\Hiring\HiringPermissions;

final class HiringMenuContributor implements BelongsToModule, MenuContributor
{
    public function moduleSlug(): string
    {
        return 'hiring';
    }

    public function groups(User $user, MenuMode $mode): array
    {
        if ($mode === MenuMode::Admin) {
            return [];
        }

        if (! $user->can(HiringPermissions::ACCESS)) {
            return [];
        }

        return [
            new NavGroup('hiring', 'Hiring', [
                NavItem::route('hiring-vacancies', 'Vacancies', 'user-search', HiringPermissions::ACCESS, 'hiring.vacancies.index', 'hiring.vacancies.*', 'hiring'),
                NavItem::route('hiring-import', 'Import', 'upload', HiringPermissions::ACCESS, 'hiring.import.index', 'hiring.import.*', 'hiring'),
            ], icon: 'user-plus'),
        ];
    }
}
