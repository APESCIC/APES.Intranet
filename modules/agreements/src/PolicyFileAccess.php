<?php

namespace Modules\Agreements;

use App\Core\Access\AccessMatrix;
use App\Models\User;
use Modules\Hr\HrPermissions;

/**
 * ACL for official policy files on the private disk.
 *
 * | Action | Legal | Admin | HR | Other |
 * | --- | --- | --- | --- | --- |
 * | Upload / replace / withdraw | yes | yes | no | no |
 * | Index / download | yes | yes | yes | no |
 */
final class PolicyFileAccess
{
    public static function canManage(?User $user): bool
    {
        return $user !== null && $user->can(AccessMatrix::LEGAL_ACCESS);
    }

    public static function canRead(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->can(AccessMatrix::LEGAL_ACCESS) || $user->can(HrPermissions::ACCESS);
    }
}
