<?php

namespace App\Core\Access\Http\Controllers;

use App\Core\Access\AccessGuideMatrix;
use App\Core\Access\RoleName;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Who can see what": the handbook page that explains the approved groups and
 * the role-by-capability matrix.
 */
class AccessGuideController
{
    public function __invoke(Request $request): View
    {
        /** @var array<string, string> $groupRoles */
        $groupRoles = config('intranet.group_roles', []);

        $groups = collect($groupRoles)->map(fn (string $role, string $group) => [
            'group' => $group,
            'role' => RoleName::from($role),
        ])->values();

        /** @var User|null $user */
        $user = $request->user();
        $highlightRole = $user ? self::primaryRole($user) : null;

        return view('core.access-guide', [
            'accountTypes' => $groups->filter(fn (array $row) => $row['role']->isAccountType())->values(),
            'permissionRoles' => $groups->reject(fn (array $row) => $row['role']->isAccountType())->values(),
            'matrixSections' => AccessGuideMatrix::sections(),
            'matrixColumns' => AccessGuideMatrix::columns(),
            'highlightRole' => $highlightRole,
            'freshSignInMinutes' => (int) config('intranet.fresh_signin_minutes', 15),
        ]);
    }

    private static function primaryRole(User $user): ?RoleName
    {
        foreach (RoleName::byPrecedence() as $role) {
            if ($user->hasRole($role->value)) {
                return $role;
            }
        }

        return null;
    }
}
