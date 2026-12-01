<?php

namespace Modules\Helpdesk\Navigation;

use App\Core\Access\AccessMatrix;
use App\Core\Modules\BelongsToModule;
use App\Core\Navigation\MenuContributor;
use App\Core\Navigation\MenuMode;
use App\Core\Navigation\NavGroup;
use App\Core\Navigation\NavItem;
use App\Models\User;
use Modules\Helpdesk\HelpdeskPermissions;

final class HelpdeskMenuContributor implements BelongsToModule, MenuContributor
{
    public function moduleSlug(): string
    {
        return 'helpdesk';
    }

    public function groups(User $user, MenuMode $mode): array
    {
        if ($mode === MenuMode::Admin) {
            return [];
        }

        return [
            new NavGroup('helpdesk', 'Help desk', [
                NavItem::route('help-desk', 'Help desk', 'life-buoy', AccessMatrix::INTRANET_ACCESS, 'helpdesk.tickets.index', 'helpdesk.tickets.*', 'helpdesk'),
            ], foldInto: 'help'),
            new NavGroup('helpdesk-queues', 'Help desk queues', [
                NavItem::route('helpdesk-it', 'IT queue', 'monitor-cog', HelpdeskPermissions::QUEUE_IT, 'helpdesk.queues.it', null, 'helpdesk'),
                NavItem::route('helpdesk-management', 'Management queue', 'building-2', HelpdeskPermissions::QUEUE_MANAGEMENT, 'helpdesk.queues.management', null, 'helpdesk'),
                NavItem::route('helpdesk-reports', 'Help desk reports', 'chart-column', HelpdeskPermissions::REPORTS_VIEW, 'helpdesk.reports.index', 'helpdesk.reports.*', 'helpdesk'),
            ], foldInto: 'help'),
            new NavGroup(
                'staff-manage-helpdesk',
                'Manage',
                [
                    NavItem::route(
                        'helpdesk-topics',
                        'Topics and routing',
                        'tags',
                        HelpdeskPermissions::CATEGORIES_MANAGE,
                        'admin.helpdesk.categories.index',
                        null,
                        'helpdesk',
                        'Queues, SLA targets and identity checks',
                    ),
                ],
                icon: 'settings-2',
                foldInto: 'manage',
            ),
        ];
    }
}
