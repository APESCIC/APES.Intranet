<?php

namespace Modules\Rota\Support;

use App\Core\Organisation\OrganisationMembership;
use App\Core\Organisation\OrganisationUnit;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Illuminate\Support\Collection;
use Modules\Rota\Models\Shift;

/**
 * Narrows rota rows and shifts using organisation unit filters (D7).
 */
final class RotaOrganisationFilter
{
    public function __construct(private readonly RotaCalendarContext $context) {}

    /**
     * @return Collection<int, User>
     */
    public function peopleForGrid(Collection $candidates): Collection
    {
        if (! $this->context->hasOrgFilters()) {
            return $candidates->unique('id')->values();
        }

        return $candidates
            ->filter(fn (User $user) => $this->userMatches($user))
            ->unique('id')
            ->values();
    }

    public function shiftVisible(Shift $shift): bool
    {
        if (! $this->context->hasOrgFilters()) {
            return true;
        }

        if ($this->internalLocationFilter() !== null && ! $this->shiftMatchesInternalLocation($shift)) {
            return false;
        }

        if ($shift->user_id === null) {
            return $this->teamScopeUnitIds() === [] || $this->openShiftVisibleWithoutAssignee();
        }

        $member = $shift->relationLoaded('member') ? $shift->member : $shift->member()->first();

        return $member !== null && $this->userMatches($member);
    }

    public function userMatches(User $user): bool
    {
        $teamIds = $this->teamScopeUnitIds();
        if ($teamIds === [] && $this->internalLocationFilter() === null) {
            return true;
        }

        if ($teamIds !== []) {
            $membershipTeamIds = OrganisationMembership::query()
                ->open()
                ->where('user_id', $user->getKey())
                ->pluck('organisation_unit_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if (array_intersect($teamIds, $membershipTeamIds) === []) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<int>
     */
    public function teamScopeUnitIds(): array
    {
        $filters = $this->context->orgFilters;
        $ids = [];

        foreach (['team', 'department', 'division', 'org_site'] as $key) {
            $id = $filters[$key] ?? null;
            if ($id !== null) {
                $ids[] = $id;
            }
        }

        if ($ids === []) {
            return [];
        }

        $teamIds = [];
        foreach ($ids as $unitId) {
            $unit = OrganisationUnit::query()->find($unitId);
            if ($unit === null) {
                continue;
            }
            $teamIds = array_merge($teamIds, $this->teamIdsUnder($unit));
        }

        return array_values(array_unique($teamIds));
    }

    public function internalLocationName(): ?string
    {
        $id = $this->internalLocationFilter();
        if ($id === null) {
            return null;
        }

        return OrganisationUnit::query()->find($id)?->name;
    }

    private function internalLocationFilter(): ?int
    {
        $id = $this->context->orgFilters['internal_location'] ?? null;

        return $id !== null ? (int) $id : null;
    }

    private function shiftMatchesInternalLocation(Shift $shift): bool
    {
        $name = $this->internalLocationName();
        if ($name === null || $name === '') {
            return true;
        }

        return str_contains($shift->role, $name);
    }

    private function openShiftVisibleWithoutAssignee(): bool
    {
        return $this->teamScopeUnitIds() === [];
    }

    /**
     * @return list<int>
     */
    private function teamIdsUnder(OrganisationUnit $unit): array
    {
        return match ($unit->unitType()) {
            OrganisationUnitType::Team => [(int) $unit->getKey()],
            OrganisationUnitType::Site => OrganisationUnit::query()
                ->ofType(OrganisationUnitType::Team)
                ->active()
                ->where('usual_site_id', $unit->getKey())
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
            OrganisationUnitType::Department, OrganisationUnitType::Division => $this->collectTeamIdsRecursive($unit),
            default => [],
        };
    }

    /**
     * @return list<int>
     */
    private function collectTeamIdsRecursive(OrganisationUnit $unit): array
    {
        $teamIds = [];
        $children = OrganisationUnit::query()
            ->where('parent_id', $unit->getKey())
            ->active()
            ->get();

        foreach ($children as $child) {
            if ($child->unitType() === OrganisationUnitType::Team) {
                $teamIds[] = (int) $child->getKey();
            } else {
                $teamIds = array_merge($teamIds, $this->collectTeamIdsRecursive($child));
            }
        }

        return $teamIds;
    }
}
