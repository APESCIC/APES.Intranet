<?php

namespace Modules\Microsoft365\Navigation;

use App\Core\Access\AccessMatrix;
use App\Core\Modules\BelongsToModule;
use App\Core\Navigation\MenuContributor;
use App\Core\Navigation\MenuMode;
use App\Core\Navigation\NavGroup;
use App\Core\Navigation\NavItem;
use App\Models\User;
use Modules\Microsoft365\Microsoft365Permissions;
use Modules\Microsoft365\Services\MicrosoftLinkRegistry;
use Modules\Microsoft365\Support\MicrosoftHelp;

final class Microsoft365MenuContributor implements BelongsToModule, MenuContributor
{
    public const TEAMS_URL = 'https://teams.microsoft.com/';

    public function __construct(private readonly MicrosoftLinkRegistry $links) {}

    public function moduleSlug(): string
    {
        return 'microsoft-365';
    }

    public function groups(User $user, MenuMode $mode): array
    {
        if ($mode === MenuMode::Admin) {
            return [];
        }

        $items = [
            NavItem::external(
                'teams',
                'Teams',
                'messages-square',
                AccessMatrix::INTRANET_ACCESS,
                self::TEAMS_URL,
                'microsoft-365',
            ),
        ];

        foreach ($this->links->forUser($user) as $link) {
            if ($link->key === 'teams') {
                continue;
            }

            $items[] = NavItem::external(
                'm365-'.$link->key,
                $link->name,
                $link->icon,
                AccessMatrix::INTRANET_ACCESS,
                $link->url,
                'microsoft-365',
            );
        }

        return [
            new NavGroup('microsoft-365', 'Apps', $items, MicrosoftHelp::note(), MicrosoftHelp::links(), 'app-window'),
            new NavGroup(
                'staff-manage-m365',
                'Manage',
                [
                    NavItem::route(
                        'm365-links',
                        'Microsoft 365 links',
                        'app-window',
                        Microsoft365Permissions::MANAGE,
                        'admin.m365-links.index',
                        'admin.m365-links.*',
                        'microsoft-365',
                        'Links shown under Apps for staff',
                    ),
                ],
                icon: 'settings-2',
                foldInto: 'manage',
            ),
        ];
    }
}
