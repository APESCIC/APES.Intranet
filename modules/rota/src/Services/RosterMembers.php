<?php

namespace Modules\Rota\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Organisation\OrganisationMembership;
use App\Core\Organisation\OrganisationUnit;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Rota\Models\Roster;
use Modules\Rota\Models\RosterMember;
use RuntimeException;

final class RosterMembers
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function resolveForTeam(OrganisationUnit $team): ?Roster
    {
        if ($team->unitType() !== OrganisationUnitType::Team) {
            return null;
        }

        if ($team->usual_site_id !== null) {
            return Roster::query()
                ->where('organisation_unit_id', $team->usual_site_id)
                ->first();
        }

        if (filled($team->default_rota_label)) {
            return Roster::query()
                ->where('label', $team->default_rota_label)
                ->first();
        }

        return null;
    }

    public function blockedFromAutoAdd(Roster $roster, User $user): bool
    {
        return RosterMember::query()
            ->where('rota_roster_id', $roster->getKey())
            ->where('user_id', $user->getKey())
            ->where('never_auto_add_again', true)
            ->exists();
    }

    public function activeMember(Roster $roster, User $user): ?RosterMember
    {
        return RosterMember::query()
            ->where('rota_roster_id', $roster->getKey())
            ->where('user_id', $user->getKey())
            ->active()
            ->first();
    }

    public function add(Roster $roster, User $member, ?User $addedBy, bool $autoAdded = false): RosterMember
    {
        if ($this->activeMember($roster, $member) !== null) {
            throw new RuntimeException('That person is already on the roster.');
        }

        return DB::transaction(function () use ($roster, $member, $addedBy, $autoAdded): RosterMember {
            $row = RosterMember::query()->create([
                'rota_roster_id' => $roster->getKey(),
                'user_id' => $member->getKey(),
                'added_at' => now(),
                'added_by' => $addedBy?->getKey(),
                'auto_added' => $autoAdded,
            ]);

            $this->audit->record('operations.rota_roster_member_added', $member, [
                'rota_roster_id' => $roster->getKey(),
                'roster_label' => $roster->displayName(),
                'auto_added' => $autoAdded,
                'added_by' => $addedBy?->getKey(),
            ], $addedBy);

            return $row;
        });
    }

    public function remove(Roster $roster, RosterMember $row, User $removedBy): RosterMember
    {
        abort_unless((int) $row->rota_roster_id === (int) $roster->getKey(), 404);
        abort_unless($row->isActive(), 422);

        return DB::transaction(function () use ($roster, $row, $removedBy): RosterMember {
            $row->forceFill([
                'removed_at' => now(),
                'removed_by' => $removedBy->getKey(),
                'never_auto_add_again' => true,
            ])->save();

            $this->audit->record('operations.rota_roster_member_removed', $row->user, [
                'rota_roster_id' => $roster->getKey(),
                'roster_label' => $roster->displayName(),
                'removed_by' => $removedBy->getKey(),
                'rota_roster_member_id' => $row->getKey(),
            ], $removedBy);

            return $row->fresh();
        });
    }

    public function autoAddForUser(User $user): ?RosterMember
    {
        $primary = OrganisationMembership::query()
            ->open()
            ->where('user_id', $user->getKey())
            ->where('is_primary', true)
            ->with('unit')
            ->first();

        $team = $primary?->unit;
        if ($team === null) {
            return null;
        }

        $roster = $this->resolveForTeam($team);
        if ($roster === null) {
            return null;
        }

        if ($this->blockedFromAutoAdd($roster, $user) || $this->activeMember($roster, $user) !== null) {
            return null;
        }

        return $this->add($roster, $user, addedBy: null, autoAdded: true);
    }
}
