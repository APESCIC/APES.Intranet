<?php

use App\Core\Access\RoleName;
use App\Core\Organisation\OrganisationMemberships;
use App\Core\Organisation\OrganisationUnits;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('searches and filters the directory', function () {
    $viewer = User::factory()->create()->assignRole(RoleName::Management->value);
    User::factory()->create(['name' => 'Alex Care', 'team' => 'Care', 'skills' => ['First aid']])->assignRole(RoleName::Staff->value);
    User::factory()->create(['name' => 'Blake Office', 'team' => 'Office', 'skills' => ['Admin']])->assignRole(RoleName::Volunteer->value);

    $this->actingAs($viewer)
        ->get(route('people.directory.index', ['q' => 'Alex', 'type' => 'staff', 'team' => 'Care', 'skill' => 'First aid']))
        ->assertOk()
        ->assertSee('Alex Care')
        ->assertDontSee('Blake Office');
});

it('hides inactive people from the directory', function () {
    $viewer = User::factory()->create()->assignRole(RoleName::Management->value);
    User::factory()->inactive()->create(['name' => 'Gone Person'])->assignRole(RoleName::Staff->value);

    $this->actingAs($viewer)
        ->get(route('people.directory.index'))
        ->assertOk()
        ->assertDontSee('Gone Person');
});

it('hides another team from a member of Rabbit and Guinea Pig Care', function () {
    $units = app(OrganisationUnits::class);
    $memberships = app(OrganisationMemberships::class);

    $animalCare = $units->create(['type' => OrganisationUnitType::Division, 'name' => 'Animal Care']);
    $smallMammals = $units->create([
        'type' => OrganisationUnitType::Department,
        'name' => 'Small Mammals',
        'parent_id' => $animalCare->id,
    ]);
    $reptiles = $units->create([
        'type' => OrganisationUnitType::Department,
        'name' => 'Reptiles and Amphibians',
        'parent_id' => $animalCare->id,
    ]);
    $rabbitTeam = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Rabbit and Guinea Pig Care',
        'parent_id' => $smallMammals->id,
    ]);
    $reptileTeam = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Reptile Husbandry',
        'parent_id' => $reptiles->id,
    ]);

    $viewer = User::factory()->create(['name' => 'Mira Rabbit'])->assignRole(RoleName::Staff->value);
    $teammate = User::factory()->create(['name' => 'Jonah Rabbit'])->assignRole(RoleName::Staff->value);
    $other = User::factory()->create(['name' => 'Nia Reptile'])->assignRole(RoleName::Staff->value);

    $memberships->add($viewer, $rabbitTeam, primary: true);
    $memberships->add($teammate, $rabbitTeam, primary: true);
    $memberships->add($other, $reptileTeam, primary: true);

    $this->actingAs($viewer)
        ->get(route('people.directory.index'))
        ->assertOk()
        ->assertSee('Mira Rabbit')
        ->assertSee('Jonah Rabbit')
        ->assertDontSee('Nia Reptile');
});

it('lets management see every team in the directory', function () {
    $units = app(OrganisationUnits::class);
    $memberships = app(OrganisationMemberships::class);

    $division = $units->create(['type' => OrganisationUnitType::Division, 'name' => 'Animal Care']);
    $department = $units->create([
        'type' => OrganisationUnitType::Department,
        'name' => 'Small Mammals',
        'parent_id' => $division->id,
    ]);
    $rabbitTeam = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Rabbit and Guinea Pig Care',
        'parent_id' => $department->id,
    ]);
    $reptileTeam = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Reptile Husbandry',
        'parent_id' => $department->id,
    ]);

    $manager = User::factory()->create(['name' => 'Manager Person'])->assignRole(RoleName::Management->value);
    $rabbit = User::factory()->create(['name' => 'Rabbit Person'])->assignRole(RoleName::Staff->value);
    $reptile = User::factory()->create(['name' => 'Reptile Person'])->assignRole(RoleName::Staff->value);

    $memberships->add($rabbit, $rabbitTeam, primary: true);
    $memberships->add($reptile, $reptileTeam, primary: true);

    $this->actingAs($manager)
        ->get(route('people.directory.index'))
        ->assertOk()
        ->assertSee('Rabbit Person')
        ->assertSee('Reptile Person');
});
