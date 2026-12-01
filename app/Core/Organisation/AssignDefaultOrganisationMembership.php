<?php

namespace App\Core\Organisation;

use App\Models\User;

/**
 * On first sign-in (no open organisation membership yet), assign the single
 * team flagged as default for new members. Never invents a team when none is
 * flagged, and never overrides an admin change already recorded.
 */
final class AssignDefaultOrganisationMembership
{
    public function __construct(private readonly OrganisationMemberships $memberships) {}

    public function handle(User $user): ?OrganisationMembership
    {
        $hasOpen = OrganisationMembership::query()
            ->open()
            ->where('user_id', $user->getKey())
            ->exists();

        if ($hasOpen) {
            return null;
        }

        $defaultTeam = OrganisationUnit::query()
            ->ofType(OrganisationUnitType::Team)
            ->active()
            ->where('is_default_for_new_members', true)
            ->first();

        if ($defaultTeam === null) {
            return null;
        }

        return $this->memberships->add($user, $defaultTeam, primary: true);
    }
}
