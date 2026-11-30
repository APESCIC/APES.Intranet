<?php

namespace App\Core\Navigation;

use App\Core\Access\AccessMatrix;
use App\Models\User;

final class ApesAppsMenuContributor implements MenuContributor
{
    public function groups(User $user, MenuMode $mode): array
    {
        if ($mode === MenuMode::Admin) {
            return [];
        }

        $easmUrl = trim((string) config('intranet.easm_url'));
        $myApesUrl = trim((string) config('intranet.myapes_account_url'));

        $items = [];

        if ($easmUrl !== '') {
            $items[] = NavItem::external(
                'apes-easm',
                'EASM',
                'shield',
                AccessMatrix::INTRANET_ACCESS,
                $easmUrl,
                description: 'External animal records',
            );
        }

        if ($myApesUrl !== '') {
            $items[] = NavItem::external(
                'apes-myapes-account',
                'MyAPES Account',
                'circle-user',
                AccessMatrix::INTRANET_ACCESS,
                $myApesUrl,
                description: 'Member account portal',
            );
        }

        if ($items === []) {
            return [];
        }

        return [
            new NavGroup(
                'apes-apps',
                'Apps',
                $items,
                icon: 'app-window',
                foldInto: 'microsoft-365',
            ),
        ];
    }
}
