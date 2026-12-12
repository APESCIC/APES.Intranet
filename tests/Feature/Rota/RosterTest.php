<?php

use App\Core\Access\RoleName;
use App\Core\Audit\AuditLog;
use App\Core\Organisation\OrganisationMemberships;
use App\Core\Organisation\OrganisationUnits;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Operations\Models\Site;
use Modules\Rota\AssignDefaultRosterMembership;
use Modules\Rota\Models\Roster;
use Modules\Rota\Models\RosterMember;
use Modules\Rota\Services\RosterMembers;
use Tests\Support\Operations;

uses(RefreshDatabase::class);

function rosterFixture(): array
{
    Operations::seedRoles();

    $units = app(OrganisationUnits::class);
    $memberships = app(OrganisationMemberships::class);

    $division = $units->create([
        'type' => OrganisationUnitType::Division,
        'name' => 'Animal Care',
    ]);
    $department = $units->create([
        'type' => OrganisationUnitType::Department,
        'name' => 'Small Mammals',
        'parent_id' => $division->id,
    ]);
    $mainShelter = $units->create([
        'type' => OrganisationUnitType::Site,
        'name' => 'Main Shelter',
    ]);
    $rabbitTeam = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Rabbit and Guinea Pig Care',
        'parent_id' => $department->id,
        'usual_site_id' => $mainShelter->id,
        'default_rota_label' => 'Main Shelter rota',
        'is_default_for_new_members' => true,
    ]);

    $roster = Roster::query()->create([
        'organisation_unit_id' => $mainShelter->id,
        'label' => 'Main Shelter rota',
    ]);

    $site = Operations::site('Rabbit and Guinea Pig Care', 'Main Shelter');
    $supervisor = Operations::member(RoleName::Supervisor, ['team' => 'Rabbit and Guinea Pig Care']);
    $memberships->add($supervisor, $rabbitTeam, primary: true);

    return compact('roster', 'rabbitTeam', 'site', 'supervisor', 'memberships');
}

it('lets a manager add someone to the roster', function () {
    ['roster' => $roster, 'supervisor' => $supervisor, 'memberships' => $memberships, 'rabbitTeam' => $rabbitTeam] = rosterFixture();

    $member = User::factory()->create(['team' => 'Rabbit and Guinea Pig Care']);
    $memberships->add($member, $rabbitTeam, primary: true);

    $this->actingAs($supervisor)
        ->post(route('rota.rosters.members.store', $roster), ['user_id' => $member->id])
        ->assertRedirect();

    expect(RosterMember::query()->active()->where('user_id', $member->id)->exists())->toBeTrue()
        ->and(AuditLog::query()->where('event', 'operations.rota_roster_member_added')->exists())->toBeTrue();

    $this->actingAs($supervisor)
        ->get(route('rota.rosters.show', $roster))
        ->assertOk()
        ->assertSee($member->name);
});

it('records a removal and requires confirmation', function () {
    ['roster' => $roster, 'supervisor' => $supervisor, 'memberships' => $memberships, 'rabbitTeam' => $rabbitTeam] = rosterFixture();

    $member = User::factory()->create(['team' => 'Rabbit and Guinea Pig Care', 'name' => 'Blair Chen']);
    $memberships->add($member, $rabbitTeam, primary: true);
    $row = app(RosterMembers::class)->add($roster, $member, $supervisor, autoAdded: false);

    $this->actingAs($supervisor)
        ->delete(route('rota.rosters.members.destroy', [$roster, $row]))
        ->assertSessionHasErrors('confirm');

    $this->actingAs($supervisor)
        ->delete(route('rota.rosters.members.destroy', [$roster, $row]), ['confirm' => '1'])
        ->assertRedirect();

    $row->refresh();

    expect($row->removed_at)->not->toBeNull()
        ->and($row->never_auto_add_again)->toBeTrue()
        ->and($row->removed_by)->toBe($supervisor->id)
        ->and(AuditLog::query()->where('event', 'operations.rota_roster_member_removed')->exists())->toBeTrue();
});

it('auto-adds on first sign-in only once and never after a manual removal', function () {
    ['roster' => $roster, 'memberships' => $memberships, 'rabbitTeam' => $rabbitTeam, 'supervisor' => $supervisor] = rosterFixture();

    $newcomer = User::factory()->create(['team' => null, 'name' => 'Mira Soltani']);
    $memberships->add($newcomer, $rabbitTeam, primary: true);

    expect(app(AssignDefaultRosterMembership::class)->handle($newcomer))->not->toBeNull();

    $active = RosterMember::query()->active()->where('user_id', $newcomer->id)->first();

    expect($active)->not->toBeNull()
        ->and($active->auto_added)->toBeTrue();

    expect(app(AssignDefaultRosterMembership::class)->handle($newcomer->fresh()))->toBeNull();

    app(RosterMembers::class)->remove($roster, $active, $supervisor);

    expect(app(AssignDefaultRosterMembership::class)->handle($newcomer->fresh()))->toBeNull();
});

it('prunes removed roster rows past the working-time retention window', function () {
    config(['intranet.retention.rota.working_time_years' => 2]);

    ['roster' => $roster, 'supervisor' => $supervisor] = rosterFixture();
    $member = User::factory()->create();
    $row = RosterMember::query()->create([
        'rota_roster_id' => $roster->id,
        'user_id' => $member->id,
        'added_at' => CarbonImmutable::now()->subYears(4),
        'removed_at' => CarbonImmutable::now()->subYears(3),
        'removed_by' => $supervisor->id,
        'never_auto_add_again' => true,
    ]);

    $this->artisan('rota:prune-retained')->assertSuccessful();

    expect(RosterMember::query()->whereKey($row->id)->exists())->toBeFalse()
        ->and(AuditLog::query()->where('event', 'operations.rota_roster_member_retention_deleted')->exists())->toBeTrue();
});

it('forbids supervisors from managing rosters outside their team site', function () {
    ['roster' => $roster] = rosterFixture();
    $otherSupervisor = Operations::member(RoleName::Supervisor, ['team' => 'Office']);
    $otherSite = Site::query()->create(['name' => 'Office block', 'team' => 'Office', 'active' => true]);

    expect($otherSite)->toBeInstanceOf(Site::class);

    $this->actingAs($otherSupervisor)
        ->get(route('rota.rosters.show', $roster))
        ->assertForbidden();
});
