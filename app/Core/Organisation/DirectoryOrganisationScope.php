<?php

namespace App\Core\Organisation;

use App\Core\Access\AccessMatrix;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Scopes the people directory by organisation team membership.
 * Roles stay app-wide; units decide which people appear in the first list.
 */
final class DirectoryOrganisationScope
{
    public function appliesTo(User $viewer): bool
    {
        return ! $viewer->can(AccessMatrix::TEAM_MANAGE);
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function apply(Builder $query, User $viewer): Builder
    {
        if (! $this->appliesTo($viewer)) {
            return $query;
        }

        $teamIds = OrganisationMembership::query()
            ->open()
            ->where('user_id', $viewer->getKey())
            ->pluck('organisation_unit_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($teamIds === []) {
            return $query->whereKey($viewer->getKey());
        }

        return $query->where(function (Builder $inner) use ($viewer, $teamIds): void {
            $inner->whereKey($viewer->getKey())
                ->orWhereHas('openOrganisationMemberships', function (Builder $membership) use ($teamIds): void {
                    $membership->whereIn('organisation_unit_id', $teamIds);
                });
        });
    }
}
