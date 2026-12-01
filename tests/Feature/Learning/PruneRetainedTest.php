<?php

use App\Core\Access\RoleName;
use App\Core\Audit\AuditLog;
use App\Models\User;
use Database\Seeders\LearningPermissionsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Learning\EnrolmentMethod;
use Modules\Learning\LearningPermissions;
use Modules\Learning\Models\Course;
use Modules\Learning\Models\Enrolment;
use Modules\Learning\Services\CourseAuthoringService;
use Modules\Learning\Services\EnrolmentService;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(LearningPermissionsSeeder::class);
    config([
        'intranet.retention.learning.enrolment_years_after_end' => 1,
        'intranet.retention.learning.progress_years_after_end' => 1,
        'intranet.retention.learning.submission_years_after_end' => 1,
        'intranet.retention.learning.grade_years_after_end' => 1,
    ]);
});

function pruneManager(): User
{
    $user = User::factory()->create();
    $user->assignRole(RoleName::Admin->value);
    $user->givePermissionTo([
        LearningPermissions::ACCESS,
        LearningPermissions::COURSE_AUTHOR,
        LearningPermissions::ENROL_MANAGE,
    ]);

    return $user;
}

function pruneCourse(User $author): Course
{
    $service = app(CourseAuthoringService::class);
    $course = $service->createCourse(['title' => 'Retention course'], $author);
    $section = $service->addSection($course, 'Core');
    $lesson = $service->addLesson($section, 'Welcome', '<p>Hello</p>');
    $service->publishLesson($lesson, $author);

    return $course->refresh();
}

it('does not delete enrolments still inside the retention period', function () {
    $manager = pruneManager();
    $learner = User::factory()->create();
    $learner->assignRole(RoleName::Staff->value);
    $learner->givePermissionTo(LearningPermissions::ACCESS);

    $course = pruneCourse($manager);
    $enrolment = app(EnrolmentService::class)->enrolManual($course, $learner, $manager, [
        'starts_at' => now()->subYears(2)->toDateTimeString(),
        'ends_at' => now()->subMonths(3)->toDateTimeString(),
    ]);
    $enrolment->forceFill([
        'status' => Enrolment::STATUS_ENDED,
        'ended_at' => now()->subMonths(3),
    ])->save();

    $this->artisan('learning:prune-retained')->assertSuccessful();

    expect(Enrolment::query()->find($enrolment->id))->not->toBeNull()
        ->and(AuditLog::query()->where('event', 'learning.enrolment_retention_deleted')->exists())->toBeFalse();
});

it('prunes ended enrolments past retention and writes audit events', function () {
    $manager = pruneManager();
    $learner = User::factory()->create();
    $learner->assignRole(RoleName::Staff->value);
    $learner->givePermissionTo(LearningPermissions::ACCESS);

    $course = pruneCourse($manager);
    $enrolment = app(EnrolmentService::class)->enrolManual($course, $learner, $manager, [
        'starts_at' => now()->subYears(4)->toDateTimeString(),
        'ends_at' => now()->subYears(2)->toDateTimeString(),
    ]);
    $enrolment->forceFill([
        'status' => Enrolment::STATUS_ENDED,
        'ended_at' => now()->subYears(2),
        'method' => EnrolmentMethod::Manual,
    ])->save();

    $this->artisan('learning:prune-retained')->assertSuccessful();

    expect(Enrolment::query()->find($enrolment->id))->toBeNull()
        ->and(AuditLog::query()->where('event', 'learning.enrolment_retention_deleted')->exists())->toBeTrue();
});
