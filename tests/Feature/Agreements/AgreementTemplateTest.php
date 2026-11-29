<?php

use App\Core\Access\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Agreements\Models\Agreement;
use Modules\Agreements\Models\AgreementTemplate;
use Modules\Agreements\Models\AgreementTemplateVersion;
use Modules\Agreements\Services\AgreementTemplatePublisher;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/**
 * @param  list<RoleName>  $roles
 */
function templateActor(object $test, array $roles): User
{
    $user = User::factory()->create()->syncRoles(array_map(fn (RoleName $role) => $role->value, $roles));
    $test->actingAs($user)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    return $user;
}

it('lets legal publish template versions and shows version history', function () {
    $template = AgreementTemplate::query()->create([
        'member_type' => 'volunteer',
        'title' => 'Volunteer agreement',
    ]);

    $publisher = templateActor($this, [RoleName::Staff, RoleName::Legal]);

    $this->get(route('agreements.templates.index'))
        ->assertOk()
        ->assertSee('Volunteer agreement');

    $this->post(route('agreements.templates.store-version', $template), [
        'body' => '<p>First volunteer wording</p>',
        'change_note' => 'Initial publish',
    ])->assertRedirect(route('agreements.templates.show', $template));

    $this->get(route('agreements.templates.show', $template))
        ->assertOk()
        ->assertSee('v1')
        ->assertSee('First volunteer wording')
        ->assertSee('Initial publish');

    $this->post(route('agreements.templates.store-version', $template), [
        'body' => '<p>Updated volunteer wording</p>',
        'change_note' => 'Clarified duties',
    ])->assertRedirect();

    expect($template->versions()->count())->toBe(2)
        ->and($template->latestVersion?->version_label)->toBe('v2');
});

it('keeps signed agreements on the version they signed when a new template version is published', function () {
    $member = User::factory()->create();
    $template = AgreementTemplate::query()->create([
        'member_type' => 'staff',
        'title' => 'Staff agreement',
    ]);

    $legal = templateActor($this, [RoleName::Staff, RoleName::Legal]);

    $service = app(AgreementTemplatePublisher::class);
    $v1 = $service->publishVersion($template, $legal, '<p>Version one</p>', 'First');
    $signed = Agreement::query()->create([
        'user_id' => $member->id,
        'type' => 'staff',
        'status' => Agreement::STATUS_SIGNED,
        'title' => 'Staff agreement',
        'template_version_id' => $v1->id,
        'version_label' => $v1->version_label,
        'signed_at' => now(),
    ]);

    $v2 = $service->publishVersion($template, $legal, '<p>Version two</p>', 'Second');

    $signed->refresh();
    expect($signed->template_version_id)->toBe($v1->id)
        ->and($signed->version_label)->toBe('v1')
        ->and($v2->version_label)->toBe('v2');
});

it('refuses staff without legal access from opening templates', function () {
    AgreementTemplate::query()->create([
        'member_type' => 'student',
        'title' => 'Student agreement',
    ]);

    templateActor($this, [RoleName::Staff]);

    $this->get(route('agreements.templates.index'))->assertForbidden();
});

it('stores each version as a separate immutable row', function () {
    $template = AgreementTemplate::query()->create([
        'member_type' => 'volunteer',
        'title' => 'Volunteer agreement',
    ]);
    $legal = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Legal->value]);
    $service = app(AgreementTemplatePublisher::class);

    $v1 = $service->publishVersion($template, $legal, '<p>One</p>');
    $v2 = $service->publishVersion($template, $legal, '<p>Two</p>');

    expect(AgreementTemplateVersion::query()->find($v1->id)?->body_html)->toContain('One')
        ->and(AgreementTemplateVersion::query()->find($v2->id)?->body_html)->toContain('Two');
});
