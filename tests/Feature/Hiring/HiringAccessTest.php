<?php

use App\Core\Access\RoleName;
use App\Models\User;
use Database\Seeders\HiringPermissionsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(HiringPermissionsSeeder::class);
});

/**
 * @param  list<RoleName>  $roles
 */
function hiringActor(object $test, array $roles): User
{
    $user = User::factory()->create()->syncRoles(array_map(fn (RoleName $role) => $role->value, $roles));
    $test->actingAs($user)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    return $user;
}

it('lets HR, management and admin open vacancies and refuses staff alone', function (RoleName $role, int $status) {
    hiringActor($this, [RoleName::Staff, $role]);

    $this->get(route('hiring.vacancies.index'))->assertStatus($status);
})->with([
    'hr' => [RoleName::Hr, 200],
    'management' => [RoleName::Management, 200],
    'admin' => [RoleName::Admin, 200],
    'staff' => [RoleName::Staff, 403],
]);
