<?php

namespace Modules\Agreements\Navigation;

use App\Core\Access\AccessMatrix;
use App\Core\Modules\BelongsToModule;
use App\Core\Navigation\MenuContributor;
use App\Core\Navigation\MenuMode;
use App\Core\Navigation\NavGroup;
use App\Core\Navigation\NavItem;
use App\Models\User;

final class AgreementsMenuContributor implements BelongsToModule, MenuContributor
{
    public function moduleSlug(): string
    {
        return 'agreements';
    }

    public function groups(User $user, MenuMode $mode): array
    {
        if ($mode === MenuMode::Admin) {
            return [];
        }

        return [
            new NavGroup('agreements', 'Agreements', [
                NavItem::route(
                    'agreements-register',
                    'Agreements register',
                    'file-stack',
                    AccessMatrix::LEGAL_ACCESS,
                    'agreements.register.index',
                    'agreements.register.*',
                    'agreements',
                ),
                NavItem::route(
                    'agreements-send',
                    'Send for signing',
                    'send',
                    AccessMatrix::LEGAL_ACCESS,
                    'agreements.signing.create',
                    'agreements.signing.*',
                    'agreements',
                ),
                NavItem::route(
                    'agreements-mine',
                    'My agreements',
                    'file-check',
                    AccessMatrix::INTRANET_ACCESS,
                    'agreements.mine',
                    'agreements.mine',
                    'agreements',
                ),
                NavItem::route(
                    'legal-register',
                    'Legal register',
                    'scroll-text',
                    AccessMatrix::LEGAL_ACCESS,
                    'agreements.legal.index',
                    'agreements.legal.*',
                    'agreements',
                ),
                NavItem::route(
                    'agreement-templates',
                    'Agreement templates',
                    'files',
                    AccessMatrix::LEGAL_ACCESS,
                    'agreements.templates.index',
                    'agreements.templates.*',
                    'agreements',
                ),
                NavItem::route(
                    'official-policies',
                    'Official policies',
                    'landmark',
                    AccessMatrix::LEGAL_ACCESS,
                    'agreements.policies.index',
                    'agreements.policies.*',
                    'agreements',
                ),
            ], icon: 'file-stack'),
        ];
    }
}
