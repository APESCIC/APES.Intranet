<?php

namespace Tests\Support;

use App\Core\Access\RoleName;
use App\Core\Organisation\OrganisationMemberships;
use App\Core\Organisation\OrganisationUnits;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Organisation + rota week data for calendar feature tests.
 */
final class RotaCalendarFixture
{
    /**
     * @return array<string, mixed>
     */
    public static function organisation(): array
    {
        Operations::seedRoles();

        $units = app(OrganisationUnits::class);
        $memberships = app(OrganisationMemberships::class);

        $division = $units->create([
            'type' => OrganisationUnitType::Division,
            'name' => 'Animal Care',
        ]);
        $rabbitDept = $units->create([
            'type' => OrganisationUnitType::Department,
            'name' => 'Small Mammals',
            'parent_id' => $division->id,
        ]);
        $reptileDept = $units->create([
            'type' => OrganisationUnitType::Department,
            'name' => 'Reptiles and Amphibians',
            'parent_id' => $division->id,
        ]);
        $mainShelter = $units->create([
            'type' => OrganisationUnitType::Site,
            'name' => 'Main Shelter',
        ]);
        $smallMammalRoom = $units->create([
            'type' => OrganisationUnitType::InternalLocation,
            'name' => 'Small Mammal Room',
            'parent_id' => $mainShelter->id,
        ]);
        $reptileRoom = $units->create([
            'type' => OrganisationUnitType::InternalLocation,
            'name' => 'Reptile Room 1',
            'parent_id' => $mainShelter->id,
        ]);
        $rabbitTeam = $units->create([
            'type' => OrganisationUnitType::Team,
            'name' => 'Rabbit and Guinea Pig Care',
            'parent_id' => $rabbitDept->id,
            'usual_site_id' => $mainShelter->id,
        ]);
        $reptileTeam = $units->create([
            'type' => OrganisationUnitType::Team,
            'name' => 'Reptile Husbandry',
            'parent_id' => $reptileDept->id,
            'usual_site_id' => $mainShelter->id,
        ]);

        $site = Operations::site('Rabbit and Guinea Pig Care', 'Main Shelter');
        $supervisor = Operations::member(RoleName::Supervisor, ['team' => 'Rabbit and Guinea Pig Care']);
        $memberships->add($supervisor, $rabbitTeam, primary: true);

        $rabbitMember = User::factory()->create(['name' => 'Rabbit Carer', 'team' => 'Rabbit and Guinea Pig Care'])->assignRole(RoleName::Staff->value);
        $reptileMember = User::factory()->create(['name' => 'Reptile Carer', 'team' => 'Reptile Husbandry'])->assignRole(RoleName::Staff->value);
        $memberships->add($rabbitMember, $rabbitTeam, primary: true);
        $memberships->add($reptileMember, $reptileTeam, primary: true);

        $dualMember = User::factory()->create(['name' => 'Dual Team Pat', 'team' => 'Rabbit and Guinea Pig Care'])->assignRole(RoleName::Staff->value);
        $memberships->add($dualMember, $rabbitTeam, primary: true);
        $memberships->add($dualMember, $reptileTeam, primary: false);

        $weekStart = CarbonImmutable::parse('2026-12-07');
        $week = Operations::week($site, weekStart: $weekStart);

        Operations::shift($week, $rabbitMember, $weekStart->setTime(9, 0), role: 'Small Mammal Room · Morning feed');
        Operations::shift($week, $reptileMember, $weekStart->setTime(10, 0), role: 'Reptile Room 1 · Habitat check');
        Operations::shift($week, $dualMember, $weekStart->addDay()->setTime(11, 0), role: 'Small Mammal Room · Lunch');

        return compact(
            'site',
            'supervisor',
            'rabbitTeam',
            'reptileTeam',
            'smallMammalRoom',
            'reptileRoom',
            'rabbitMember',
            'reptileMember',
            'dualMember',
            'week',
            'weekStart',
        );
    }
}
