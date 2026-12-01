<?php

namespace Modules\Operations;

use App\Core\Access\RoleName;

final class OperationsPermissions
{
    public const SITES_MANAGE = 'operations.sites.manage';

    public const ROTA_VIEW = 'operations.rota.view';

    public const ROTA_MANAGE = 'operations.rota.manage';

    public const ROTA_MANAGE_ALL = 'operations.rota.manage_all';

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
            self::ROTA_VIEW => 'Open the person-by-day rota week table for every active team (read only)',
            self::ROTA_MANAGE => 'Build and publish rotas and shift templates: own team for supervisors, every team when paired with manage all',
            self::ROTA_MANAGE_ALL => 'Build and publish rotas for every active team (with rota manage)',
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
            RoleName::Staff->value => [self::ROTA_VIEW, ...$timesheets],
            RoleName::Supervisor->value => [self::ROTA_MANAGE, self::TASKS_MANAGE, self::CHECKLISTS_MANAGE, ...$timesheets],
            RoleName::Management->value => [self::ROTA_MANAGE, self::ROTA_MANAGE_ALL, self::TASKS_MANAGE, self::HOURS_EXPORT, self::CHECKLISTS_MANAGE, ...$timesheets],
            RoleName::Hr->value => [self::ROTA_MANAGE, self::ROTA_MANAGE_ALL, self::HOURS_EXPORT, ...$timesheets],
            RoleName::Admin->value => array_keys(self::permissions()),
        ];
    }
}
