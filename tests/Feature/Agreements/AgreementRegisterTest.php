<?php

use App\Core\Access\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Agreements\Models\Agreement;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/**
 * @param  list<RoleName>  $roles
 */
function agreementsActor(object $test, array $roles, bool $fresh = true): User
{
    $user = User::factory()->create()->syncRoles(array_map(fn (RoleName $role) => $role->value, $roles));
    $test->actingAs($user)->withSession(['intranet.auth_time' => $fresh ? now()->getTimestamp() : now()->subHour()->getTimestamp()]);

    return $user;
}

it('lets Legal and Admin open the register and refuses staff', function (RoleName $role, int $status) {
    agreementsActor($this, [RoleName::Staff, $role]);

    $this->get(route('agreements.register.index'))->assertStatus($status);
})->with([
    'legal' => [RoleName::Legal, 200],
    'admin' => [RoleName::Admin, 200],
    'staff' => [RoleName::Staff, 403],
    'hr' => [RoleName::Hr, 403],
]);

it('shows each member status on the register', function () {
    $member = User::factory()->create(['name' => 'Sam Example']);
    Agreement::query()->create([
        'user_id' => $member->id,
        'type' => 'volunteer',
        'status' => Agreement::STATUS_SIGNED,
        'title' => 'Volunteer agreement',
        'version_label' => 'v1',
        'signed_at' => now(),
    ]);

    agreementsActor($this, [RoleName::Staff, RoleName::Legal]);

    $this->get(route('agreements.register.index'))
        ->assertOk()
        ->assertSee('Sam Example')
        ->assertSee('signed')
        ->assertSee('Volunteer agreement');
});

it('filters the register by status', function () {
    $member = User::factory()->create();
    Agreement::query()->create([
        'user_id' => $member->id,
        'type' => 'staff',
        'status' => Agreement::STATUS_DRAFT,
        'title' => 'Draft only',
    ]);
    Agreement::query()->create([
        'user_id' => $member->id,
        'type' => 'staff',
        'status' => Agreement::STATUS_SIGNED,
        'title' => 'Signed only',
        'signed_at' => now(),
    ]);

    agreementsActor($this, [RoleName::Staff, RoleName::Legal]);

    $this->get(route('agreements.register.index', ['status' => 'signed']))
        ->assertOk()
        ->assertSee('Signed only')
        ->assertDontSee('Draft only');
});

it('exports a CSV that matches the filtered register', function () {
    $member = User::factory()->create(['name' => 'Pat Export', 'email' => 'pat.export@example.test']);
    Agreement::query()->create([
        'user_id' => $member->id,
        'type' => 'student',
        'status' => Agreement::STATUS_PENDING,
        'title' => 'Student placement',
        'version_label' => 'v2',
    ]);

    agreementsActor($this, [RoleName::Staff, RoleName::Legal]);

    $response = $this->get(route('agreements.register.export', ['status' => 'pending_signature']));
    $response->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toContain('Member,Email,Type,Title,Status,Version,Starts,Ends')
        ->and($csv)->toContain('PDF')
        ->and($csv)->toContain('Pat Export')
        ->and($csv)->toContain('pat.export@example.test')
        ->and($csv)->toContain('Student placement')
        ->and($csv)->toContain('pending_signature');
});

it('links a signed agreement to the Cloudron PDF route not SharePoint', function () {
    Storage::fake('local');
    Storage::disk('local')->put('agreements/signed/demo.pdf', '%PDF-1.4 demo');

    $member = User::factory()->create();
    $agreement = Agreement::query()->create([
        'user_id' => $member->id,
        'type' => 'staff',
        'status' => Agreement::STATUS_SIGNED,
        'title' => 'Staff handbook acknowledgement',
        'signed_at' => now(),
        'signed_pdf_path' => 'agreements/signed/demo.pdf',
    ]);

    agreementsActor($this, [RoleName::Staff, RoleName::Legal]);

    $this->get(route('agreements.register.index'))
        ->assertOk()
        ->assertSee(route('agreements.files.pdf', $agreement), false)
        ->assertDontSee('sharepoint', false);

    $this->get(route('agreements.files.pdf', $agreement))->assertOk();
});

it('lets any signed-in member open my agreements', function () {
    $member = agreementsActor($this, [RoleName::Staff]);
    Agreement::query()->create([
        'user_id' => $member->id,
        'type' => 'staff',
        'status' => Agreement::STATUS_PENDING,
        'title' => 'Mine to sign',
    ]);

    $this->get(route('agreements.mine'))
        ->assertOk()
        ->assertSee('Mine to sign');
});
