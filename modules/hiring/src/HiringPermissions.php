<?php

namespace Modules\Hiring;

use App\Core\Access\RoleName;

/**
 * Spatie permission names for the Hiring module.
 */
final class HiringPermissions
{
    public const ACCESS = 'hiring.access';

    /**
     * @return array<string, string>
     */
    public static function permissions(): array
    {
        return [
            self::ACCESS => 'Open vacancies and the hiring pipeline',
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function grants(): array
    {
        return [
            RoleName::Hr->value => [self::ACCESS],
            RoleName::Management->value => [self::ACCESS],
            RoleName::Admin->value => [self::ACCESS],
        ];
    }
}
