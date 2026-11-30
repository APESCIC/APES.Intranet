<?php

use App\Core\Access\RoleName;
use App\Models\User;
use Database\Seeders\HiringPermissionsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Agreements\Models\Agreement;
use Modules\Agreements\Models\AgreementTemplate;
use Modules\Agreements\Services\AgreementTemplatePublisher;
use Modules\Hiring\Models\Application;
use Modules\Hiring\Models\Candidate;
use Modules\Hiring\Models\Vacancy;
use Modules\Hr\Models\ChecklistTemplate;
use Modules\Hr\Models\MemberChecklist;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(HiringPermissionsSeeder::class);
});

it('accept offer creates a member user, onboarding checklist and pending agreement', function () {
    $hr = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Hr->value]);
    $this->actingAs($hr)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    $template = AgreementTemplate::query()->create([
        'member_type' => 'staff',
        'title' => 'Staff agreement',
    ]);
    app(AgreementTemplatePublisher::class)->publishVersion(
        $template,
        $hr,
        '<p>Staff terms for demo</p>',
        'Test publish',
    );

    $vacancy = Vacancy::query()->create([
        'title' => 'Keeper',
        'role_type' => Vacancy::ROLE_STAFF,
        'status' => Vacancy::STATUS_OPEN,
        'created_by' => $hr->id,
    ]);

    $candidate = Candidate::query()->create([
        'name' => 'Robin Newhire',
        'email' => 'robin.newhire@example.test',
    ]);

    $application = Application::query()->create([
        'vacancy_id' => $vacancy->id,
        'candidate_id' => $candidate->id,
        'stage' => Application::STAGE_OFFER,
    ]);

    $this->post(route('hiring.applications.accept-offer', $application))
        ->assertRedirect(route('hiring.applications.show', $application))
        ->assertSessionHas('status');

    $application->refresh();
    $candidate->refresh();

    expect($application->stage)->toBe(Application::STAGE_OFFER_ACCEPTED)
        ->and($candidate->user_id)->not->toBeNull();

    $member = User::query()->findOrFail($candidate->user_id);
    expect($member->email)->toBe('robin.newhire@example.test')
        ->and($member->hasRole(RoleName::Staff->value))->toBeTrue();

    $checklist = MemberChecklist::query()->where('user_id', $member->id)->firstOrFail();
    expect($checklist->kind)->toBe(ChecklistTemplate::KIND_ONBOARDING)
        ->and($checklist->member_type)->toBe('staff');

    $agreement = Agreement::query()->where('user_id', $member->id)->firstOrFail();
    expect($agreement->status)->toBe(Agreement::STATUS_PENDING)
        ->and($agreement->template_version_id)->not->toBeNull();
});
