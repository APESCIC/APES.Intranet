<?php

namespace App\Core\Organisation;

use App\Core\Audit\AuditLogger;
use App\Core\Organisation\Exceptions\InvalidOrganisationUnitException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class OrganisationMemberships
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function add(User $user, OrganisationUnit $unit, bool $primary = false): OrganisationMembership
    {
        if (! $unit->unitType()->acceptsMembership()) {
            throw new InvalidOrganisationUnitException('People may only join organisation teams.');
        }

        $existing = OrganisationMembership::query()
            ->open()
            ->where('user_id', $user->getKey())
            ->where('organisation_unit_id', $unit->getKey())
            ->first();

        if ($existing !== null) {
            if ($primary && ! $existing->is_primary) {
                return $this->makePrimary($existing);
            }

            return $existing;
        }

        return DB::transaction(function () use ($user, $unit, $primary): OrganisationMembership {
            $openCount = OrganisationMembership::query()
                ->open()
                ->where('user_id', $user->getKey())
                ->count();

            $makePrimary = $primary || $openCount === 0;

            if ($makePrimary) {
                OrganisationMembership::query()
                    ->open()
                    ->where('user_id', $user->getKey())
                    ->update(['is_primary' => false]);
            }

            $membership = OrganisationMembership::query()->create([
                'user_id' => $user->getKey(),
                'organisation_unit_id' => $unit->getKey(),
                'is_primary' => $makePrimary,
                'ended_at' => null,
            ]);

            $this->syncPrimaryTeamLabel($user);

            $this->audit->record('organisation.membership_added', $user, [
                'organisation_unit_id' => $unit->getKey(),
                'unit_name' => $unit->name,
                'is_primary' => $makePrimary,
            ]);

            return $membership->fresh(['unit']) ?? $membership;
        });
    }

    public function makePrimary(OrganisationMembership $membership): OrganisationMembership
    {
        if (! $membership->isOpen()) {
            throw new InvalidOrganisationUnitException('Ended memberships cannot be made primary.');
        }

        return DB::transaction(function () use ($membership): OrganisationMembership {
            OrganisationMembership::query()
                ->open()
                ->where('user_id', $membership->user_id)
                ->update(['is_primary' => false]);

            $membership->forceFill(['is_primary' => true])->save();

            $user = $membership->user()->firstOrFail();
            $this->syncPrimaryTeamLabel($user);

            $this->audit->record('organisation.membership_primary_set', $user, [
                'organisation_unit_id' => $membership->organisation_unit_id,
            ]);

            return $membership->fresh(['unit']) ?? $membership;
        });
    }

    public function end(OrganisationMembership $membership): OrganisationMembership
    {
        if (! $membership->isOpen()) {
            return $membership;
        }

        return DB::transaction(function () use ($membership): OrganisationMembership {
            $wasPrimary = $membership->is_primary;
            $membership->forceFill([
                'is_primary' => false,
                'ended_at' => now(),
            ])->save();

            $user = $membership->user()->firstOrFail();

            if ($wasPrimary) {
                $next = OrganisationMembership::query()
                    ->open()
                    ->where('user_id', $user->getKey())
                    ->orderBy('id')
                    ->first();

                if ($next !== null) {
                    $next->forceFill(['is_primary' => true])->save();
                }
            }

            $this->syncPrimaryTeamLabel($user);

            $this->audit->record('organisation.membership_ended', $user, [
                'organisation_unit_id' => $membership->organisation_unit_id,
            ]);

            return $membership->fresh() ?? $membership;
        });
    }

    public function endAllOpenFor(User $user): void
    {
        $open = OrganisationMembership::query()
            ->open()
            ->where('user_id', $user->getKey())
            ->get();

        foreach ($open as $membership) {
            $this->end($membership);
        }
    }

    public function syncPrimaryTeamLabel(User $user): void
    {
        $primary = OrganisationMembership::query()
            ->open()
            ->where('user_id', $user->getKey())
            ->where('is_primary', true)
            ->with('unit')
            ->first();

        $teamName = $primary?->unit?->name;

        if ($user->team !== $teamName) {
            $user->forceFill(['team' => $teamName])->save();
        }
    }

    public function primaryTeam(User $user): ?OrganisationUnit
    {
        $membership = OrganisationMembership::query()
            ->open()
            ->where('user_id', $user->getKey())
            ->where('is_primary', true)
            ->with('unit')
            ->first();

        return $membership?->unit;
    }

    /**
     * @return list<int>
     */
    public function openTeamIds(User $user): array
    {
        return OrganisationMembership::query()
            ->open()
            ->where('user_id', $user->getKey())
            ->pluck('organisation_unit_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
