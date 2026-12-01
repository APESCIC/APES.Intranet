<?php

use App\Core\Access\RoleName;
use App\Core\Audit\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hr\Models\Absence;
use Modules\Hr\Models\HrRecord;
use Modules\Hr\Models\IdentityCheck;
use Modules\Hr\Models\LeaveRequest;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    config([
        'intranet.retention.hr.leave_years' => 1,
        'intranet.retention.hr.record_years_after_leave' => 1,
        'intranet.retention.hr.dbs_years_after_leave' => 1,
        'intranet.retention.hr.right_to_work_years_after_leave' => 1,
        'intranet.retention.hr.appraisal_years_after_leave' => 1,
        'intranet.retention.hr.training_years_after_leave' => 1,
        'intranet.retention.hr.checklist_years_after_leave' => 1,
        'intranet.retention.hr.recognition_years_after_leave' => 1,
    ]);
});

it('does not delete leave or HR records still inside the retention period', function () {
    $member = User::factory()->create();
    $member->assignRole(RoleName::Staff->value);

    $keepLeave = LeaveRequest::query()->create([
        'user_id' => $member->id,
        'starts_on' => now()->subMonths(6)->toDateString(),
        'ends_on' => now()->subMonths(5)->toDateString(),
        'days' => 2,
        'status' => LeaveRequest::STATUS_APPROVED,
        'reason' => 'Recent leave',
    ]);

    $keepAbsence = Absence::query()->create([
        'user_id' => $member->id,
        'absent_on' => now()->subMonths(3)->toDateString(),
        'reason' => 'Recent absence',
        'recorded_by' => $member->id,
    ]);

    $keepRecord = HrRecord::query()->create([
        'user_id' => $member->id,
        'employment_status' => 'Left',
        'start_date' => now()->subYears(3)->toDateString(),
        'end_date' => now()->subMonths(6)->toDateString(),
    ]);

    $this->artisan('hr:prune-retained')->assertSuccessful();

    expect(LeaveRequest::query()->find($keepLeave->id))->not->toBeNull()
        ->and(Absence::query()->find($keepAbsence->id))->not->toBeNull()
        ->and(HrRecord::query()->find($keepRecord->id))->not->toBeNull()
        ->and(AuditLog::query()->where('event', 'like', 'hr.%retention_deleted')->exists())->toBeFalse();
});

it('prunes leave and left HR records past retention and writes audit events', function () {
    $member = User::factory()->create();
    $member->assignRole(RoleName::Staff->value);

    $oldLeave = LeaveRequest::query()->create([
        'user_id' => $member->id,
        'starts_on' => now()->subYears(3)->toDateString(),
        'ends_on' => now()->subYears(2)->subMonth()->toDateString(),
        'days' => 2,
        'status' => LeaveRequest::STATUS_APPROVED,
        'reason' => 'Old leave',
    ]);

    $oldAbsence = Absence::query()->create([
        'user_id' => $member->id,
        'absent_on' => now()->subYears(2)->subMonth()->toDateString(),
        'reason' => 'Old absence',
        'recorded_by' => $member->id,
    ]);

    $oldRecord = HrRecord::query()->create([
        'user_id' => $member->id,
        'employment_status' => 'Left',
        'start_date' => now()->subYears(5)->toDateString(),
        'end_date' => now()->subYears(2)->toDateString(),
    ]);

    IdentityCheck::query()->create([
        'user_id' => $member->id,
        'check_type' => IdentityCheck::TYPE_DBS,
        'label' => 'Old DBS',
        'checked_on' => now()->subYears(3)->toDateString(),
    ]);

    $this->artisan('hr:prune-retained')->assertSuccessful();

    expect(LeaveRequest::query()->find($oldLeave->id))->toBeNull()
        ->and(Absence::query()->find($oldAbsence->id))->toBeNull()
        ->and(HrRecord::query()->find($oldRecord->id))->toBeNull()
        ->and(IdentityCheck::query()->where('user_id', $member->id)->exists())->toBeFalse()
        ->and(AuditLog::query()->where('event', 'hr.leave_retention_deleted')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('event', 'hr.record_retention_deleted')->exists())->toBeTrue();
});
