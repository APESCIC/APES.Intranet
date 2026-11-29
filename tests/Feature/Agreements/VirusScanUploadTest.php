<?php

use App\Core\Access\RoleName;
use App\Core\Audit\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Agreements\Models\OfficialPolicyFile;
use Modules\Agreements\VirusScan\FakeVirusScanner;
use Modules\Agreements\VirusScan\VirusScanner;
use Modules\Agreements\VirusScan\VirusScanResult;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('local');
    config(['agreements.virus_scanner' => 'fake', 'agreements.virus_scan_required' => false]);
});

it('stores a clean policy file and audits the scan', function () {
    $legal = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Legal->value]);
    $this->actingAs($legal)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    $upload = UploadedFile::fake()->createWithContent('clean.txt', 'This is a clean policy body.');

    $this->post(route('agreements.policies.store'), [
        'title' => 'Clean policy',
        'file' => $upload,
    ])->assertRedirect(route('agreements.policies.index'));

    expect(OfficialPolicyFile::query()->count())->toBe(1);
    Storage::disk('local')->assertExists(OfficialPolicyFile::query()->first()->disk_path);

    expect(AuditLog::query()->where('event', 'agreements.policy_virus_scan')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('event', 'agreements.policy_uploaded')->exists())->toBeTrue();
});

it('rejects an infected upload and does not store it', function () {
    $this->app->instance(VirusScanner::class, new class implements VirusScanner
    {
        public function scan(string $contents, string $filename): VirusScanResult
        {
            return VirusScanResult::infected('fake', 'EICAR test signature detected in '.$filename);
        }
    });

    $legal = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Legal->value]);
    $this->actingAs($legal)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    $upload = UploadedFile::fake()->createWithContent('suspect.txt', 'looks fine to the OS');

    $this->from(route('agreements.policies.index'))
        ->post(route('agreements.policies.store'), [
            'title' => 'Infected upload',
            'file' => $upload,
        ])
        ->assertRedirect(route('agreements.policies.index'))
        ->assertSessionHasErrors('file');

    expect(OfficialPolicyFile::query()->count())->toBe(0);
    expect(AuditLog::query()->where('event', 'agreements.policy_virus_scan')->exists())->toBeTrue();
    expect(AuditLog::query()->where('event', 'agreements.policy_uploaded')->exists())->toBeFalse();
});

it('detects the EICAR test string in the fake scanner', function () {
    $scanner = new FakeVirusScanner;
    $infected = $scanner->scan(FakeVirusScanner::EICAR, 'eicar.com');
    $clean = $scanner->scan('harmless policy text', 'policy.txt');

    expect($infected->status)->toBe(VirusScanResult::STATUS_INFECTED)
        ->and($clean->isClean())->toBeTrue();
});
