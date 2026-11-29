<?php

use App\Core\Access\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Agreements\Models\OfficialPolicyFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('local');
});

it('lets legal upload a policy and see it in the index', function () {
    $legal = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Legal->value]);
    $this->actingAs($legal)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    $upload = UploadedFile::fake()->create('safeguarding.pdf', 120, 'application/pdf');

    $this->post(route('agreements.policies.store'), [
        'title' => 'Safeguarding policy',
        'file' => $upload,
    ])->assertRedirect(route('agreements.policies.index'));

    $file = OfficialPolicyFile::query()->first();
    expect($file)->not->toBeNull()
        ->and($file->title)->toBe('Safeguarding policy');

    Storage::disk('local')->assertExists($file->disk_path);
    expect($file->disk_path)->toStartWith('agreements/policies/');

    $this->get(route('agreements.policies.index'))
        ->assertOk()
        ->assertSee('Safeguarding policy');

    $this->get(route('agreements.policies.download', $file))->assertOk();
});

it('refuses staff without legal access', function () {
    $staff = User::factory()->create()->syncRoles([RoleName::Staff->value]);
    $this->actingAs($staff)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    $this->get(route('agreements.policies.index'))->assertForbidden();
    $this->post(route('agreements.policies.store'), [
        'title' => 'Blocked',
        'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
    ])->assertForbidden();
});
