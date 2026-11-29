<?php

use App\Core\Access\RoleName;
use App\Core\Notifications\Notifications\IntranetAlert;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Modules\Agreements\Models\Agreement;
use Modules\Agreements\Models\AgreementTemplate;
use Modules\Agreements\Services\AgreementTemplatePublisher;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('local');
});

/**
 * @param  list<RoleName>  $roles
 */
function signingActor(object $test, array $roles): User
{
    $user = User::factory()->create()->syncRoles(array_map(fn (RoleName $role) => $role->value, $roles));
    $test->actingAs($user)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    return $user;
}

it('lets legal send an agreement for signing and notifies the member', function () {
    Notification::fake();

    $member = User::factory()->create()->syncRoles([RoleName::Staff->value]);
    $legal = signingActor($this, [RoleName::Staff, RoleName::Legal]);
    $template = AgreementTemplate::query()->create([
        'member_type' => 'staff',
        'title' => 'Staff agreement',
    ]);
    $version = app(AgreementTemplatePublisher::class)
        ->publishVersion($template, $legal, '<p>Please keep confidentiality.</p>', 'Initial');

    $this->post(route('agreements.signing.store'), [
        'user_id' => $member->id,
        'template_version_id' => $version->id,
        'title' => 'Staff agreement 2026',
        'ends_on' => now()->addYear()->toDateString(),
    ])->assertRedirect();

    $agreement = Agreement::query()->first();
    expect($agreement)->not->toBeNull()
        ->and($agreement->status)->toBe(Agreement::STATUS_PENDING)
        ->and($agreement->user_id)->toBe($member->id)
        ->and($agreement->template_version_id)->toBe($version->id);

    Notification::assertSentTo($member, IntranetAlert::class);
});

it('lets the member sign while signed in and updates the register', function () {
    $member = User::factory()->create()->syncRoles([RoleName::Staff->value]);
    $legal = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Legal->value]);
    $template = AgreementTemplate::query()->create([
        'member_type' => 'volunteer',
        'title' => 'Volunteer agreement',
    ]);
    $version = app(AgreementTemplatePublisher::class)
        ->publishVersion($template, $legal, '<p>Volunteer duties</p>');

    $agreement = Agreement::query()->create([
        'user_id' => $member->id,
        'type' => 'volunteer',
        'status' => Agreement::STATUS_PENDING,
        'title' => 'Volunteer agreement v1',
        'template_version_id' => $version->id,
        'version_label' => $version->version_label,
        'content_hash' => hash('sha256', $version->body_html),
    ]);

    $this->actingAs($member)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    $this->get(route('agreements.sign.show', $agreement))
        ->assertOk()
        ->assertSee('Volunteer duties', false);

    $this->post(route('agreements.sign.store', $agreement), [
        'signature_typed' => 'Alex Volunteer',
        'confirm' => '1',
    ])->assertRedirect(route('agreements.mine'));

    $agreement->refresh();
    expect($agreement->status)->toBe(Agreement::STATUS_SIGNED)
        ->and($agreement->signed_at)->not->toBeNull()
        ->and($agreement->signature_path)->not->toBeNull()
        ->and($agreement->content_hash)->toBe(hash('sha256', $version->body_html));

    Storage::disk('local')->assertExists($agreement->signature_path);

    $this->actingAs($legal)->withSession(['intranet.auth_time' => now()->getTimestamp()]);
    $this->get(route('agreements.register.index', ['status' => 'signed']))
        ->assertOk()
        ->assertSee('Volunteer agreement v1');
});

it('refuses another member from opening someone else\'s sign page', function () {
    $owner = User::factory()->create();
    $other = signingActor($this, [RoleName::Staff]);
    $agreement = Agreement::query()->create([
        'user_id' => $owner->id,
        'type' => 'staff',
        'status' => Agreement::STATUS_PENDING,
        'title' => 'Private request',
    ]);

    $this->get(route('agreements.sign.show', $agreement))->assertForbidden();
});
