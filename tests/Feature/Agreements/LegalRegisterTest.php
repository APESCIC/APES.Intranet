<?php

use App\Core\Access\RoleName;
use App\Core\Notifications\Notifications\IntranetAlert;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Modules\Agreements\Models\LegalOrganisationRecord;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/**
 * @param  list<RoleName>  $roles
 */
function legalRegisterActor(object $test, array $roles): User
{
    $user = User::factory()->create()->syncRoles(array_map(fn (RoleName $role) => $role->value, $roles));
    $test->actingAs($user)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    return $user;
}

it('lets Legal open the legal register and refuses non-legal roles', function (RoleName $role, int $status) {
    legalRegisterActor($this, [RoleName::Staff, $role]);

    $this->get(route('agreements.legal.index'))->assertStatus($status);
})->with([
    'legal' => [RoleName::Legal, 200],
    'admin' => [RoleName::Admin, 200],
    'staff' => [RoleName::Staff, 403],
    'hr' => [RoleName::Hr, 403],
]);

it('stores a contract and lists it', function () {
    $owner = User::factory()->create(['name' => 'Owner Example']);
    legalRegisterActor($this, [RoleName::Staff, RoleName::Legal]);

    $this->post(route('agreements.legal.store'), [
        'kind' => LegalOrganisationRecord::KIND_CONTRACT,
        'title' => 'Cloud hosting MOU',
        'counterparty' => 'Example Ltd',
        'owner_id' => $owner->id,
        'starts_on' => now()->toDateString(),
        'ends_on' => now()->addDays(20)->toDateString(),
        'notes' => 'Fake demo only.',
    ])->assertRedirect(route('agreements.legal.index'));

    $this->get(route('agreements.legal.index'))
        ->assertOk()
        ->assertSee('Cloud hosting MOU')
        ->assertSee('Owner Example');
});

it('sends an expiry reminder to the owner 30 days before ends_on', function () {
    Notification::fake();

    $owner = User::factory()->create()->assignRole(RoleName::Legal->value);
    LegalOrganisationRecord::query()->create([
        'kind' => LegalOrganisationRecord::KIND_DATA_SHARING,
        'title' => 'Data share with LMS',
        'owner_id' => $owner->id,
        'ends_on' => now()->addDays(15)->toDateString(),
    ]);

    Artisan::call('agreements:remind-legal-expiry', ['--days' => 30]);

    Notification::assertSentTo($owner, IntranetAlert::class);
});
