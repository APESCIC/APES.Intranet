<?php

use App\Core\Organisation\OrganisationMembership;
use App\Core\Organisation\OrganisationMemberships;
use App\Core\Organisation\OrganisationUnits;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\People\Services\MemberDirectorySync;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('ends open organisation memberships when a member is deactivated by directory sync', function () {
    $units = app(OrganisationUnits::class);
    $memberships = app(OrganisationMemberships::class);

    $division = $units->create(['type' => OrganisationUnitType::Division, 'name' => 'Animal Care']);
    $department = $units->create([
        'type' => OrganisationUnitType::Department,
        'name' => 'Small Mammals',
        'parent_id' => $division->id,
    ]);
    $team = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Rabbit and Guinea Pig Care',
        'parent_id' => $department->id,
    ]);

    $user = User::factory()->create(['is_active' => true, 'oidc_sub' => 'sub-gone']);
    $memberships->add($user, $team, primary: true);

    expect(OrganisationMembership::query()->open()->where('user_id', $user->id)->count())->toBe(1);

    $sync = app(MemberDirectorySync::class);
    $method = new ReflectionMethod($sync, 'deactivate');
    $method->setAccessible(true);
    $method->invoke($sync, $user, 'test');

    expect(OrganisationMembership::query()->open()->where('user_id', $user->id)->count())->toBe(0)
        ->and(OrganisationMembership::query()->where('user_id', $user->id)->whereNotNull('ended_at')->count())->toBe(1)
        ->and($user->fresh()->team)->toBeNull();
});
