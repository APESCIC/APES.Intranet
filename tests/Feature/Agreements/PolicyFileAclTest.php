<?php

use App\Core\Access\RoleName;
use App\Core\Audit\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Agreements\Models\OfficialPolicyFile;
use Modules\Agreements\PolicyFileAccess;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('local');
});

it('applies the official policy ACL matrix', function (RoleName $role, bool $manage, bool $read) {
    $user = User::factory()->create()->syncRoles([RoleName::Staff->value, $role->value]);

    expect(PolicyFileAccess::canManage($user))->toBe($manage)
        ->and(PolicyFileAccess::canRead($user))->toBe($read);
})->with([
    'legal' => [RoleName::Legal, true, true],
    'admin' => [RoleName::Admin, true, true],
    'hr' => [RoleName::Hr, false, true],
    'staff' => [RoleName::Staff, false, false],
]);

it('lets HR download and audits the download, but refuses upload', function () {
    $legal = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Legal->value]);
    $this->actingAs($legal)->withSession(['intranet.auth_time' => now()->getTimestamp()]);
    $this->post(route('agreements.policies.store'), [
        'title' => 'HR-readable policy',
        'file' => UploadedFile::fake()->createWithContent('policy.txt', 'body'),
    ])->assertRedirect();

    $file = OfficialPolicyFile::query()->firstOrFail();

    $hr = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Hr->value]);
    $this->actingAs($hr)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    $this->get(route('agreements.policies.index'))->assertOk();
    $this->get(route('agreements.policies.download', $file))->assertOk();
    expect(AuditLog::query()->where('event', 'agreements.policy_downloaded')->exists())->toBeTrue();

    $this->post(route('agreements.policies.store'), [
        'title' => 'Blocked',
        'file' => UploadedFile::fake()->createWithContent('x.txt', 'no'),
    ])->assertForbidden();
});

it('prunes policy files past the configured retention and audits deletion', function () {
    config(['agreements.retention.policy_days' => 30]);

    $file = OfficialPolicyFile::query()->create([
        'title' => 'Old policy',
        'slug' => 'old-policy',
        'original_name' => 'old.txt',
        'disk_path' => 'agreements/policies/old.txt',
        'size_bytes' => 4,
    ]);
    OfficialPolicyFile::query()->whereKey($file->id)->update([
        'created_at' => now()->subDays(45),
        'updated_at' => now()->subDays(45),
    ]);
    Storage::disk('local')->put($file->disk_path, 'old');

    $this->artisan('agreements:prune-retained-files')->assertSuccessful();

    expect(OfficialPolicyFile::query()->find($file->id))->toBeNull();
    Storage::disk('local')->assertMissing('agreements/policies/old.txt');
    expect(AuditLog::query()->where('event', 'agreements.policy_retention_deleted')->exists())->toBeTrue();
});
