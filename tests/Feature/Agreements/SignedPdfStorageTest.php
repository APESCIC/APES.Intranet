<?php

use App\Core\Access\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Agreements\Models\Agreement;
use Modules\Agreements\Models\AgreementTemplate;
use Modules\Agreements\Services\AgreementTemplatePublisher;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('local');
});

it('stores a signed PDF and audit evidence on the private disk after signing', function () {
    $member = User::factory()->create()->syncRoles([RoleName::Staff->value]);
    $legal = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Legal->value]);
    $template = AgreementTemplate::query()->create([
        'member_type' => 'staff',
        'title' => 'Staff agreement',
    ]);
    $version = app(AgreementTemplatePublisher::class)
        ->publishVersion($template, $legal, '<p>Official wording</p>');

    $agreement = Agreement::query()->create([
        'user_id' => $member->id,
        'type' => 'staff',
        'status' => Agreement::STATUS_PENDING,
        'title' => 'Staff agreement v1',
        'template_version_id' => $version->id,
        'version_label' => $version->version_label,
        'content_hash' => hash('sha256', $version->body_html),
    ]);

    $this->actingAs($member)->withSession(['intranet.auth_time' => now()->getTimestamp()]);
    $this->post(route('agreements.sign.store', $agreement), [
        'signature_typed' => 'Sam Staff',
        'confirm' => '1',
    ])->assertRedirect(route('agreements.mine'));

    $agreement->refresh();
    expect($agreement->hasStoredPdf())->toBeTrue()
        ->and($agreement->hasAuditEvidence())->toBeTrue();

    Storage::disk('local')->assertExists($agreement->signed_pdf_path);
    Storage::disk('local')->assertExists($agreement->audit_evidence_path);
    expect(Storage::disk('local')->get($agreement->signed_pdf_path))->toStartWith('%PDF');

    $this->actingAs($legal)->withSession(['intranet.auth_time' => now()->getTimestamp()]);
    $this->get(route('agreements.files.pdf', $agreement))->assertOk();
    $this->get(route('agreements.files.audit', $agreement))
        ->assertOk()
        ->assertHeader('content-type', 'application/json');

    $staff = User::factory()->create()->syncRoles([RoleName::Staff->value]);
    $this->actingAs($staff)->withSession(['intranet.auth_time' => now()->getTimestamp()]);
    $this->get(route('agreements.files.pdf', $agreement))->assertForbidden();
    $this->get(route('agreements.files.audit', $agreement))->assertForbidden();
});
