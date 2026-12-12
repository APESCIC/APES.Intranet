<?php

namespace Modules\Rota\Support;

use App\Core\Organisation\OrganisationMembership;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Illuminate\Support\Collection;
use Modules\Operations\Support\TeamAccess;
use Modules\Rota\Models\Roster;
use Modules\Rota\RotaPermissions;

final class RosterAccess
{
    /**
     * @return Collection<int, Roster>
     */
    public static function manageableRosters(User $user): Collection
    {
        if (! $user->can(RotaPermissions::MANAGE)) {
            return collect();
        }

        $query = Roster::query()->with('organisationUnit')->orderBy('label');

        if ($user->can(RotaPermissions::MANAGE_ALL)) {
            return $query->get();
        }

        $usualSiteIds = OrganisationMembership::query()
            ->open()
            ->where('user_id', $user->getKey())
            ->with('unit')
            ->get()
            ->map(fn (OrganisationMembership $membership) => $membership->unit?->usual_site_id)
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $manageableSiteNames = TeamAccess::manageableSites($user, RotaPermissions::MANAGE)
            ->pluck('name')
            ->all();

        return $query->get()->filter(function (Roster $roster) use ($usualSiteIds, $manageableSiteNames): bool {
            if (in_array((int) $roster->organisation_unit_id, $usualSiteIds, true)) {
                return true;
            }

            $unit = $roster->organisationUnit;
            if ($unit === null || $unit->unitType() !== OrganisationUnitType::Site) {
                return false;
            }

            foreach ($manageableSiteNames as $siteName) {
                if ($siteName === $unit->name || str_starts_with($siteName, $unit->name.' ')) {
                    return true;
                }
            }

            return false;
        })->values();
    }

    public static function canManage(User $user, Roster $roster): bool
    {
        return self::manageableRosters($user)->contains(fn (Roster $candidate) => (int) $candidate->getKey() === (int) $roster->getKey());
    }
}
