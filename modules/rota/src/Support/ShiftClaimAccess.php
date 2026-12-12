<?php

namespace Modules\Rota\Support;

use App\Core\Organisation\OrganisationUnit;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Modules\Operations\Models\Site;
use Modules\Rota\Models\Roster;
use Modules\Rota\Models\Shift;
use Modules\Rota\Services\RosterMembers;

/**
 * Who may ask to claim an open shift (roster membership when a site roster exists).
 */
final class ShiftClaimAccess
{
    public function __construct(private readonly RosterMembers $rosterMembers) {}

    public function canClaim(User $user, Shift $shift): bool
    {
        $shift->loadMissing(['rotaWeek', 'site']);

        if (! $shift->isOpen() || ! $shift->rotaWeek->isPublished() || $shift->starts_at->isPast()) {
            return false;
        }

        return $this->onSiteRoster($user, $shift->site);
    }

    public function onSiteRoster(User $user, Site $site): bool
    {
        $roster = $this->resolveRosterForSite($site);
        if ($roster === null) {
            return true;
        }

        return $this->rosterMembers->activeMember($roster, $user) !== null;
    }

    public function resolveRosterForSite(Site $site): ?Roster
    {
        $linked = Roster::query()->where('operations_site_id', $site->getKey())->first();
        if ($linked !== null) {
            return $linked;
        }

        $orgSite = OrganisationUnit::query()
            ->ofType(OrganisationUnitType::Site)
            ->active()
            ->where('name', $site->name)
            ->first();

        if ($orgSite === null) {
            return null;
        }

        return Roster::query()->where('organisation_unit_id', $orgSite->getKey())->first();
    }
}
