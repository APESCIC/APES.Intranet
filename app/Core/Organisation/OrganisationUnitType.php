<?php

namespace App\Core\Organisation;

enum OrganisationUnitType: string
{
    case Division = 'division';
    case Department = 'department';
    case Team = 'team';
    case Site = 'site';
    case InternalLocation = 'internal_location';

    public function label(): string
    {
        return match ($this) {
            self::Division => 'Division',
            self::Department => 'Department',
            self::Team => 'Team',
            self::Site => 'Site',
            self::InternalLocation => 'Internal location',
        };
    }

    public function requiredParentType(): ?self
    {
        return match ($this) {
            self::Division, self::Site => null,
            self::Department => self::Division,
            self::Team => self::Department,
            self::InternalLocation => self::Site,
        };
    }

    public function acceptsMembership(): bool
    {
        return $this === self::Team;
    }
}
