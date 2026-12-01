<?php

use App\Core\Audit\AuditLog;
use App\Core\Organisation\OrganisationMembership;
use App\Core\Organisation\OrganisationMemberships;
use App\Core\Organisation\OrganisationUnit;
use App\Core\Organisation\OrganisationUnits;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    fakeCloudron($this);
});

function seedDefaultTeam(): OrganisationUnit
{
    $units = app(OrganisationUnits::class);
    $division = $units->create(['type' => OrganisationUnitType::Division, 'name' => 'Animal Care']);
    $department = $units->create([
        'type' => OrganisationUnitType::Department,
        'name' => 'Small Mammals',
        'parent_id' => $division->id,
    ]);

    return $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Rabbit and Guinea Pig Care',
        'parent_id' => $department->id,
        'is_default_for_new_members' => true,
    ]);
}

it('assigns the default team once on first Cloudron sign-in', function () {
    $team = seedDefaultTeam();

    signInWithCloudron($this, ['intranet.staff'])->assertRedirect(route('dashboard'));

    $user = User::where('email', 'alex@example.test')->firstOrFail();
    $membership = OrganisationMembership::query()->open()->where('user_id', $user->id)->firstOrFail();

    expect($membership->organisation_unit_id)->toBe($team->id)
        ->and($membership->is_primary)->toBeTrue()
        ->and($user->fresh()->team)->toBe('Rabbit and Guinea Pig Care')
        ->and(AuditLog::query()->where('event', 'organisation.membership_added')->exists())->toBeTrue();
});

it('does not override an admin membership change on a later sign-in', function () {
    $units = app(OrganisationUnits::class);
    $memberships = app(OrganisationMemberships::class);
    $default = seedDefaultTeam();
    $otherTeam = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Home Visits',
        'parent_id' => $default->parent_id,
    ]);

    signInWithCloudron($this, ['intranet.staff']);
    $user = User::where('email', 'alex@example.test')->firstOrFail();
    expect($user->fresh()->team)->toBe('Rabbit and Guinea Pig Care');

    $this->post(route('logout'));

    $open = OrganisationMembership::query()->open()->where('user_id', $user->id)->firstOrFail();
    $memberships->end($open);
    $memberships->add($user->fresh(), $otherTeam, primary: true);
    expect($user->fresh()->team)->toBe('Home Visits');

    signInWithCloudron($this, ['intranet.staff']);

    expect(OrganisationMembership::query()->open()->where('user_id', $user->id)->count())->toBe(1)
        ->and($user->fresh()->team)->toBe('Home Visits')
        ->and(OrganisationMembership::query()->open()->where('user_id', $user->id)->first()->organisation_unit_id)
        ->toBe($otherTeam->id);
});

it('guesses nothing when no default team is flagged', function () {
    signInWithCloudron($this, ['intranet.staff'])->assertRedirect(route('dashboard'));

    $user = User::where('email', 'alex@example.test')->firstOrFail();

    expect(OrganisationMembership::query()->where('user_id', $user->id)->count())->toBe(0)
        ->and($user->fresh()->team)->toBeNull();
});
