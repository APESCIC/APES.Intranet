<?php

use App\Core\Organisation\Exceptions\InvalidOrganisationUnitException;
use App\Core\Organisation\OrganisationMembership;
use App\Core\Organisation\OrganisationMemberships;
use App\Core\Organisation\OrganisationUnits;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates the rescue organisation tree with membership and a primary team', function () {
    $units = app(OrganisationUnits::class);
    $memberships = app(OrganisationMemberships::class);

    $animalCare = $units->create([
        'type' => OrganisationUnitType::Division,
        'name' => 'Animal Care',
    ]);
    $smallMammals = $units->create([
        'type' => OrganisationUnitType::Department,
        'name' => 'Small Mammals',
        'parent_id' => $animalCare->id,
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
    $rabbitTeam = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Rabbit and Guinea Pig Care',
        'parent_id' => $smallMammals->id,
        'usual_site_id' => $mainShelter->id,
        'default_rota_label' => 'Main Shelter rota',
        'is_default_for_new_members' => true,
    ]);
    $homeVisits = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Home Visits',
        'parent_id' => $smallMammals->id,
        'usual_site_id' => $mainShelter->id,
    ]);

    $person = User::factory()->create(['team' => null]);

    $primary = $memberships->add($person, $rabbitTeam, primary: true);
    $secondary = $memberships->add($person, $homeVisits, primary: false);

    expect($smallMammalRoom->parent_id)->toBe($mainShelter->id)
        ->and($rabbitTeam->usual_site_id)->toBe($mainShelter->id)
        ->and($primary->is_primary)->toBeTrue()
        ->and($secondary->is_primary)->toBeFalse()
        ->and($person->fresh()->team)->toBe('Rabbit and Guinea Pig Care')
        ->and(OrganisationMembership::query()->open()->where('user_id', $person->id)->count())->toBe(2)
        ->and($units->defaultTeamForNewMembers()?->is($rabbitTeam))->toBeTrue();
});

it('refuses an orphan team without a department parent', function () {
    $units = app(OrganisationUnits::class);

    expect(fn () => $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Orphan Team',
    ]))->toThrow(InvalidOrganisationUnitException::class, 'Team units need a Department parent.');
});

it('refuses a team hanging directly under a division', function () {
    $units = app(OrganisationUnits::class);
    $division = $units->create([
        'type' => OrganisationUnitType::Division,
        'name' => 'Animal Care',
    ]);

    expect(fn () => $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Misplaced Team',
        'parent_id' => $division->id,
    ]))->toThrow(InvalidOrganisationUnitException::class, 'Team units must hang under a Department.');
});

it('keeps only one primary team and syncs users.team', function () {
    $units = app(OrganisationUnits::class);
    $memberships = app(OrganisationMemberships::class);

    $division = $units->create(['type' => OrganisationUnitType::Division, 'name' => 'Animal Care']);
    $department = $units->create([
        'type' => OrganisationUnitType::Department,
        'name' => 'Small Mammals',
        'parent_id' => $division->id,
    ]);
    $teamA = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Rabbit and Guinea Pig Care',
        'parent_id' => $department->id,
    ]);
    $teamB = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Reptile Husbandry',
        'parent_id' => $department->id,
    ]);

    $person = User::factory()->create(['team' => null]);
    $memberships->add($person, $teamA, primary: true);
    $memberships->add($person, $teamB, primary: true);

    $open = OrganisationMembership::query()->open()->where('user_id', $person->id)->get();

    expect($open->where('is_primary', true))->toHaveCount(1)
        ->and($open->firstWhere('is_primary', true)?->organisation_unit_id)->toBe($teamB->id)
        ->and($person->fresh()->team)->toBe('Reptile Husbandry');
});

it('refuses membership on a non-team unit', function () {
    $units = app(OrganisationUnits::class);
    $memberships = app(OrganisationMemberships::class);
    $site = $units->create(['type' => OrganisationUnitType::Site, 'name' => 'Main Shelter']);
    $person = User::factory()->create();

    expect(fn () => $memberships->add($person, $site))
        ->toThrow(InvalidOrganisationUnitException::class, 'People may only join organisation teams.');
});
