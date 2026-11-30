<?php

use App\Core\Access\RoleName;
use App\Models\User;
use Database\Seeders\HiringPermissionsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hiring\Models\Application;
use Modules\Hiring\Models\ApplicationStageEvent;
use Modules\Hiring\Models\Candidate;
use Modules\Hiring\Models\Vacancy;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(HiringPermissionsSeeder::class);
});

it('records an application stage event with the actor when moving stage', function () {
    $hr = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Hr->value]);
    $this->actingAs($hr)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    $vacancy = Vacancy::query()->create([
        'title' => 'Test role',
        'role_type' => Vacancy::ROLE_STAFF,
        'status' => Vacancy::STATUS_OPEN,
        'created_by' => $hr->id,
    ]);

    $candidate = Candidate::query()->create([
        'name' => 'Sam Candidate',
        'email' => 'sam.candidate@example.test',
    ]);

    $application = Application::query()->create([
        'vacancy_id' => $vacancy->id,
        'candidate_id' => $candidate->id,
        'stage' => Application::STAGE_APPLIED,
    ]);

    $this->post(route('hiring.applications.stage', $application), [
        'to_stage' => Application::STAGE_SCREENING,
        'note' => 'Initial screen passed.',
    ])->assertRedirect(route('hiring.applications.show', $application));

    $application->refresh();
    expect($application->stage)->toBe(Application::STAGE_SCREENING);

    $event = ApplicationStageEvent::query()->where('application_id', $application->id)->firstOrFail();
    expect($event->from_stage)->toBe(Application::STAGE_APPLIED)
        ->and($event->to_stage)->toBe(Application::STAGE_SCREENING)
        ->and($event->actor_id)->toBe($hr->id)
        ->and($event->note)->toBe('Initial screen passed.');
});
