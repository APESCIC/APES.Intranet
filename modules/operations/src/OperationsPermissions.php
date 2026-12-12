<?php

namespace Modules\Operations;

use App\Core\Access\RoleName;

final class OperationsPermissions
{
    public const SITES_MANAGE = 'operations.sites.manage';

    public const TASKS_MANAGE = 'operations.tasks.manage';

    public const HOURS_EXPORT = 'operations.hours.export';

    public const FORMS_MANAGE = 'operations.forms.manage';

    public const CHECKLISTS_MANAGE = 'operations.checklists.manage';

    public const TIMESHEETS_USE = 'operations.timesheets.use';

    /**
     * @return array<string, string>
     */
    public static function permissions(): array
    {
        return [
            self::TIMESHEETS_USE => 'Build and submit weekly timesheets from clock records',
            self::SITES_MANAGE => 'Manage operations sites and their geofence areas',
            self::TASKS_MANAGE => 'Assign tasks to people, teams and shifts',
            self::HOURS_EXPORT => 'See and export volunteer hours totals',
            self::FORMS_MANAGE => 'Build, publish and export forms',
            self::CHECKLISTS_MANAGE => 'Set up daily checklist templates: own team for supervisors, every team for management and admin',
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function grants(): array
    {
        $timesheets = [self::TIMESHEETS_USE];

        return [
            RoleName::Staff->value => $timesheets,
            RoleName::Supervisor->value => [self::TASKS_MANAGE, self::CHECKLISTS_MANAGE, ...$timesheets],
            RoleName::Management->value => [self::TASKS_MANAGE, self::HOURS_EXPORT, self::CHECKLISTS_MANAGE, ...$timesheets],
            RoleName::Hr->value => [self::HOURS_EXPORT, ...$timesheets],
            RoleName::Admin->value => array_keys(self::permissions()),
        ];
    }
}
