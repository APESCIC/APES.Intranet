<?php

namespace Modules\Rota\Support;

use App\Core\Access\AccessMatrix;
use App\Core\Organisation\OrganisationMembership;
use App\Core\Organisation\OrganisationUnit;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Illuminate\Support\Collection;
use Modules\Operations\Models\Site;
use Modules\Rota\Models\RotaWeek;

/**
 * Resolves which people appear on a rota week (including multi-team memberships).
 */
final class RotaCalendarPeople
{
    /**
     * @return Collection<int, User>
     */
    public static function forWeek(RotaWeek $week, ?RotaOrganisationFilter $filter = null): Collection
    {
        $week->loadMissing(['site', 'shifts']);

        $assignedIds = $week->shifts
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values();

        $teamNames = self::teamNamesForSite($week->site);

        $teamUsers = User::query()
            ->active()
            ->permission(AccessMatrix::INTRANET_ACCESS)
            ->whereIn('team', $teamNames)
            ->orderBy('name')
            ->get(['id', 'name', 'team', 'job_title']);

        $memberUserIds = OrganisationMembership::query()
            ->open()
            ->whereIn('organisation_unit_id', self::teamUnitIdsForSite($week->site))
            ->pluck('user_id')
            ->unique();

        $membershipUsers = User::query()
            ->active()
            ->permission(AccessMatrix::INTRANET_ACCESS)
            ->whereIn('id', $memberUserIds)
            ->orderBy('name')
            ->get(['id', 'name', 'team', 'job_title']);

        $extraUsers = User::query()
            ->active()
            ->whereIn('id', $assignedIds->diff($teamUsers->pluck('id')->merge($membershipUsers->pluck('id'))))
            ->orderBy('name')
            ->get(['id', 'name', 'team', 'job_title']);

        $people = $teamUsers->concat($membershipUsers)->concat($extraUsers)->unique('id')->values();

        if ($filter !== null) {
            return $filter->peopleForGrid($people);
        }

        return $people;
    }

    /**
     * @return list<string>
     */
    private static function teamNamesForSite(Site $site): array
    {
        $names = array_filter([$site->team]);

        $ids = self::teamUnitIdsForSite($site);
        if ($ids !== []) {
            $fromUnits = OrganisationUnit::query()
                ->whereIn('id', $ids)
                ->pluck('name')
                ->all();
            $names = array_merge($names, $fromUnits);
        }

        return array_values(array_unique($names));
    }

    /**
     * @return list<int>
     */
    private static function teamUnitIdsForSite(Site $site): array
    {
        $orgSite = OrganisationUnit::query()
            ->ofType(OrganisationUnitType::Site)
            ->active()
            ->where('name', $site->name)
            ->first();

        if ($orgSite === null) {
            $team = OrganisationUnit::query()
                ->ofType(OrganisationUnitType::Team)
                ->active()
                ->where('name', $site->team)
                ->first();

            return $team !== null ? [(int) $team->getKey()] : [];
        }

        return OrganisationUnit::query()
            ->ofType(OrganisationUnitType::Team)
            ->active()
            ->where('usual_site_id', $orgSite->getKey())
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
