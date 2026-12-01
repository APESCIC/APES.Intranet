<?php

namespace Modules\Learning\Navigation;

use App\Core\Modules\BelongsToModule;
use App\Core\Navigation\MenuContributor;
use App\Core\Navigation\MenuMode;
use App\Core\Navigation\NavGroup;
use App\Core\Navigation\NavItem;
use App\Models\User;
use Modules\Learning\LearningPermissions;

/**
 * Staff menu stub for Learning. Kept separate from HR “My training”.
 */
final class LearningMenuContributor implements BelongsToModule, MenuContributor
{
    public function moduleSlug(): string
    {
        return 'learning';
    }

    public function groups(User $user, MenuMode $mode): array
    {
        if ($mode === MenuMode::Admin) {
            return [];
        }

        return [
            new NavGroup('learning', 'Learning', [
                NavItem::route(
                    'learning-mine',
                    'My learning',
                    'book-marked',
                    LearningPermissions::ACCESS,
                    'learning.mine',
                    'learning.mine',
                    'learning',
                ),
                NavItem::route(
                    'learning-grades',
                    'My grades',
                    'chart-bar',
                    LearningPermissions::GRADES_MINE,
                    'learning.grades.mine',
                    'learning.grades.*',
                    'learning',
                ),
                NavItem::route(
                    'learning-courses',
                    'Courses',
                    'library',
                    LearningPermissions::COURSE_AUTHOR,
                    'learning.courses.index',
                    'learning.courses.*',
                    'learning',
                ),
                NavItem::route(
                    'learning-reports',
                    'Learning reports',
                    'chart-pie',
                    LearningPermissions::GRADE_VIEW,
                    'learning.reports.index',
                    'learning.reports.*',
                    'learning',
                ),
            ], foldInto: 'people'),
        ];
    }
}
