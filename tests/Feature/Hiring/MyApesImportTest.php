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
use Modules\Hiring\Services\MyApesRecruitmentImporter;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(HiringPermissionsSeeder::class);

    config([
        'hiring.myapes_token' => '',
        'hiring.myapes_base_url' => '',
    ]);
});

it('imports applications from the fixture and skips duplicates on a second sync', function () {
    $hr = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Hr->value]);
    $this->actingAs($hr)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    $vacancy = Vacancy::query()->create([
        'title' => 'Support worker',
        'role_type' => Vacancy::ROLE_STAFF,
        'status' => Vacancy::STATUS_OPEN,
        'created_by' => $hr->id,
    ]);

    $this->post(route('hiring.import.sync'), ['vacancy_id' => $vacancy->id])
        ->assertRedirect(route('hiring.import.index'))
        ->assertSessionHas('import_result', fn (array $result) => $result['imported'] === 2 && $result['skipped'] === 0);

    expect(Application::query()->count())->toBe(2)
        ->and(Candidate::query()->count())->toBe(2)
        ->and(Application::query()->where('external_source', MyApesRecruitmentImporter::EXTERNAL_SOURCE)->count())->toBe(2);

    $application = Application::query()->where('external_id', 'myapes-app-001')->firstOrFail();
    expect($application->stage)->toBe(Application::STAGE_APPLIED)
        ->and($application->vacancy_id)->toBe($vacancy->id);

    $event = ApplicationStageEvent::query()->where('application_id', $application->id)->firstOrFail();
    expect($event->to_stage)->toBe(Application::STAGE_APPLIED)
        ->and($event->actor_id)->toBe($hr->id);

    $this->post(route('hiring.import.sync'), ['vacancy_id' => $vacancy->id])
        ->assertRedirect(route('hiring.import.index'))
        ->assertSessionHas('import_result', fn (array $result) => $result['imported'] === 0 && $result['skipped'] === 2);

    expect(Application::query()->count())->toBe(2);
});
