<?php

use App\Core\Access\RoleName;
use App\Core\Audit\AuditLog;
use App\Core\Organisation\OrganisationMembership;
use App\Core\Organisation\OrganisationUnit;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    config(['intranet.fresh_signin_minutes' => 15]);
});

/**
 * @return array{intranet.auth_time: int}
 */
function organisationFreshSignIn(): array
{
    return ['intranet.auth_time' => now()->getTimestamp()];
}

it('keeps organisation screens to admins', function () {
    $management = User::factory()->create()->assignRole(RoleName::Management->value);

    $this->actingAs($management)
        ->withSession(organisationFreshSignIn())
        ->get(route('admin.organisation.index'))
        ->assertForbidden();
});

it('lets an admin add a team member and set a primary team', function () {
    $admin = User::factory()->create()->assignRole(RoleName::Admin->value);
    $member = User::factory()->create(['name' => 'Mira Soltani', 'team' => null])->assignRole(RoleName::Staff->value);
    $session = organisationFreshSignIn();

    $this->actingAs($admin)->withSession($session)->post(route('admin.organisation.units.store'), [
        'type' => OrganisationUnitType::Division->value,
        'name' => 'Animal Care',
    ])->assertRedirect();

    $division = OrganisationUnit::query()->where('name', 'Animal Care')->firstOrFail();

    $this->actingAs($admin)->withSession($session)->post(route('admin.organisation.units.store'), [
        'type' => OrganisationUnitType::Department->value,
        'name' => 'Small Mammals',
        'parent_id' => $division->id,
    ])->assertRedirect();

    $department = OrganisationUnit::query()->where('name', 'Small Mammals')->firstOrFail();

    $this->actingAs($admin)->withSession($session)->post(route('admin.organisation.units.store'), [
        'type' => OrganisationUnitType::Team->value,
        'name' => 'Rabbit and Guinea Pig Care',
        'parent_id' => $department->id,
        'is_default_for_new_members' => '1',
    ])->assertRedirect();

    $team = OrganisationUnit::query()->where('name', 'Rabbit and Guinea Pig Care')->firstOrFail();

    $this->actingAs($admin)
        ->withSession($session)
        ->post(route('admin.organisation.units.members.store', $team), [
            'user_id' => $member->id,
            'is_primary' => '1',
        ])
        ->assertRedirect();

    $membership = OrganisationMembership::query()
        ->open()
        ->where('user_id', $member->id)
        ->where('organisation_unit_id', $team->id)
        ->firstOrFail();

    expect($membership->is_primary)->toBeTrue()
        ->and($member->fresh()->team)->toBe('Rabbit and Guinea Pig Care')
        ->and(AuditLog::query()->where('event', 'organisation.membership_added')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->withSession($session)
        ->get(route('admin.organisation.units.show', $team))
        ->assertOk()
        ->assertSee('Mira Soltani')
        ->assertSee('Primary');
});

it('shows the organisation link in the Admin menu', function () {
    $admin = User::factory()->create()->assignRole(RoleName::Admin->value);

    $this->actingAs($admin)
        ->withSession(organisationFreshSignIn())
        ->get(route('admin.organisation.index'))
        ->assertOk()
        ->assertSee('data-nav-key="organisation"', false);
});
