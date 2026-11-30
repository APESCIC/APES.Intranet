<?php

use App\Models\User;
use Database\Seeders\HrPermissionsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hr\Models\TrainingCompletion;
use Modules\Hr\Models\TrainingCourse;
use Modules\Hr\Services\TrainingService;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(HrPermissionsSeeder::class);
    app(TrainingService::class)->ensureDefaults();
});

it('imports LMS completions from a CSV for matching members', function () {
    $member = User::factory()->create(['email' => 'alex@example.test']);
    $course = TrainingCourse::query()->where('code', 'safeguarding')->firstOrFail();

    $csv = implode("\n", [
        'email,course_code,completed_on',
        'alex@example.test,safeguarding,2025-06-01',
    ]);

    $path = storage_path('app/testing-lms.csv');
    file_put_contents($path, $csv);

    $this->artisan('hr:sync-lms-completions', ['path' => $path])
        ->assertSuccessful();

    $completion = TrainingCompletion::query()
        ->where('user_id', $member->id)
        ->where('course_id', $course->id)
        ->first();

    expect($completion)->not->toBeNull()
        ->and($completion?->completed_on?->toDateString())->toBe('2025-06-01');

    @unlink($path);
});
