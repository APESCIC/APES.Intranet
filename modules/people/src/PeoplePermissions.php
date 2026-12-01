<?php

namespace Modules\People;

use App\Core\Access\RoleName;

/**
 * Spatie permission names for People routes and menus.
 */
final class PeoplePermissions
{
    public const STUDENTS_VIEW = 'people.students.view';

    /**
     * @return array<string, string>
     */
    public static function permissions(): array
    {
        return [
            self::STUDENTS_VIEW => 'Open student placements and placement hours',
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function grants(): array
    {
        return [
            RoleName::Student->value => [self::STUDENTS_VIEW],
            RoleName::Supervisor->value => [self::STUDENTS_VIEW],
            RoleName::Management->value => [self::STUDENTS_VIEW],
            RoleName::Hr->value => [self::STUDENTS_VIEW],
            RoleName::Admin->value => [self::STUDENTS_VIEW],
        ];
    }
}
