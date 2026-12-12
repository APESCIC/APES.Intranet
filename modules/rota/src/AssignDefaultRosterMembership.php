<?php

namespace Modules\Rota;

use App\Models\User;
use Modules\Rota\Models\RosterMember;
use Modules\Rota\Services\RosterMembers;

/**
 * On first sign-in, add the member to their team's usual-site roster when one
 * is known. Never overrides a manager removal flagged never_auto_add_again.
 */
final class AssignDefaultRosterMembership
{
    public function __construct(private readonly RosterMembers $rosterMembers) {}

    public function handle(User $user): ?RosterMember
    {
        return $this->rosterMembers->autoAddForUser($user);
    }
}
