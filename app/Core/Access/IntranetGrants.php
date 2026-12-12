<?php

namespace App\Core\Access;

use Modules\Communications\CommunicationsPermissions;
use Modules\Helpdesk\HelpdeskPermissions;
use Modules\Hiring\HiringPermissions;
use Modules\Hr\HrPermissions;
use Modules\Learning\LearningPermissions;
use Modules\Microsoft365\Microsoft365Permissions;
use Modules\Operations\OperationsPermissions;
use Modules\People\PeoplePermissions;
use Modules\Rota\RotaPermissions;

/**
 * Merged role grants from every module permission catalogue. Matches what
 * deploy seeders grant, for handbook pages and tests.
 */
final class IntranetGrants
{
    /**
     * @return array<string, list<string>> Role name => permission names.
     */
    public static function roleGrants(): array
    {
        $merged = [];

        foreach (self::sources() as $grants) {
            foreach ($grants as $roleName => $permissions) {
                $existing = $merged[$roleName] ?? [];
                $merged[$roleName] = array_values(array_unique([...$existing, ...$permissions]));
            }
        }

        foreach (array_keys($merged) as $roleName) {
            sort($merged[$roleName]);
        }

        ksort($merged);

        return $merged;
    }

    public static function roleHas(string $roleName, string $permission): bool
    {
        return in_array($permission, self::roleGrants()[$roleName] ?? [], true);
    }

    /**
     * @return list<array<string, list<string>>>
     */
    private static function sources(): array
    {
        return [
            AccessMatrix::grants(),
            HrPermissions::grants(),
            OperationsPermissions::grants(),
            RotaPermissions::grants(),
            HelpdeskPermissions::grants(),
            PeoplePermissions::grants(),
            CommunicationsPermissions::grants(),
            LearningPermissions::grants(),
            HiringPermissions::grants(),
            Microsoft365Permissions::grants(),
        ];
    }
}
