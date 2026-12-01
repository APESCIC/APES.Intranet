<?php

namespace Modules\Hr\Console;

use App\Core\Audit\AuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Modules\Hr\Models\Absence;
use Modules\Hr\Models\Appraisal;
use Modules\Hr\Models\HrRecord;
use Modules\Hr\Models\IdentityCheck;
use Modules\Hr\Models\LeaveRequest;
use Modules\Hr\Models\MemberChecklist;
use Modules\Hr\Models\Recognition;
use Modules\Hr\Models\TrainingCompletion;

class PruneRetained extends Command
{
    protected $signature = 'hr:prune-retained {--dry-run : List what would be removed without deleting}';

    protected $description = 'Delete HR records past the configured retention windows in config/intranet.php';

    public function handle(AuditLogger $audit): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $retention = config('intranet.retention.hr', []);

        $leaveYears = max(1, (int) ($retention['leave_years'] ?? 3));
        $recordYears = max(1, (int) ($retention['record_years_after_leave'] ?? 6));
        $dbsYears = max(1, (int) ($retention['dbs_years_after_leave'] ?? 6));
        $rtwYears = max(1, (int) ($retention['right_to_work_years_after_leave'] ?? 2));
        $appraisalYears = max(1, (int) ($retention['appraisal_years_after_leave'] ?? 6));
        $trainingYears = max(1, (int) ($retention['training_years_after_leave'] ?? 6));
        $checklistYears = max(1, (int) ($retention['checklist_years_after_leave'] ?? 2));
        $recognitionYears = max(1, (int) ($retention['recognition_years_after_leave'] ?? 2));

        $leaveCutoff = now()->subYears($leaveYears)->startOfDay();
        $this->pruneLeaveAndAbsences($audit, $dryRun, $leaveCutoff, $leaveYears);

        $leftRecords = HrRecord::query()
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', now()->subYears($recordYears)->toDateString())
            ->get();

        foreach ($leftRecords as $record) {
            $leftOn = $record->end_date;
            $this->line("HR record #{$record->id} for user {$record->user_id} (left {$leftOn->toDateString()})");

            $this->pruneIdentityChecks($audit, $dryRun, $record, $dbsYears, $rtwYears);
            $this->pruneUserRows(
                $audit,
                $dryRun,
                Appraisal::query()->where('user_id', $record->user_id)->get(),
                'hr.appraisal_retention_deleted',
                $appraisalYears,
                $leftOn,
            );
            $this->pruneUserRows(
                $audit,
                $dryRun,
                TrainingCompletion::query()->where('user_id', $record->user_id)->get(),
                'hr.training_retention_deleted',
                $trainingYears,
                $leftOn,
            );
            $this->pruneUserRows(
                $audit,
                $dryRun,
                MemberChecklist::query()->where('user_id', $record->user_id)->get(),
                'hr.checklist_retention_deleted',
                $checklistYears,
                $leftOn,
            );
            $this->pruneUserRows(
                $audit,
                $dryRun,
                Recognition::query()->where('recipient_id', $record->user_id)->get(),
                'hr.recognition_retention_deleted',
                $recognitionYears,
                $leftOn,
            );

            if ($leftOn->copy()->addYears($recordYears)->isFuture()) {
                continue;
            }

            if ($dryRun) {
                continue;
            }

            $audit->record('hr.record_retention_deleted', $record, [
                'user_id' => $record->user_id,
                'end_date' => $leftOn->toDateString(),
                'retention_years' => $recordYears,
            ]);
            $record->delete();
        }

        $this->info($dryRun ? 'Dry run complete.' : 'HR retention prune complete.');

        return self::SUCCESS;
    }

    private function pruneLeaveAndAbsences(AuditLogger $audit, bool $dryRun, mixed $leaveCutoff, int $leaveYears): void
    {
        $leaves = LeaveRequest::query()
            ->whereDate('ends_on', '<', $leaveCutoff->toDateString())
            ->get();

        foreach ($leaves as $leave) {
            $this->line("Leave request #{$leave->id} (ended {$leave->ends_on->toDateString()})");
            if ($dryRun) {
                continue;
            }

            $audit->record('hr.leave_retention_deleted', $leave, [
                'retention_years' => $leaveYears,
            ]);
            $leave->delete();
        }

        $absences = Absence::query()
            ->whereDate('absent_on', '<', $leaveCutoff->toDateString())
            ->get();

        foreach ($absences as $absence) {
            $this->line("Absence #{$absence->id} (on {$absence->absent_on->toDateString()})");
            if ($dryRun) {
                continue;
            }

            $audit->record('hr.absence_retention_deleted', $absence, [
                'retention_years' => $leaveYears,
            ]);
            $absence->delete();
        }
    }

    private function pruneIdentityChecks(
        AuditLogger $audit,
        bool $dryRun,
        HrRecord $record,
        int $dbsYears,
        int $rtwYears,
    ): void {
        $checks = IdentityCheck::query()->where('user_id', $record->user_id)->get();

        foreach ($checks as $check) {
            $years = $check->check_type === IdentityCheck::TYPE_RIGHT_TO_WORK ? $rtwYears : $dbsYears;
            if ($record->end_date->copy()->addYears($years)->isFuture()) {
                continue;
            }

            $this->line("Identity check #{$check->id} ({$check->check_type})");
            if ($dryRun) {
                continue;
            }

            $audit->record('hr.identity_check_retention_deleted', $check, [
                'check_type' => $check->check_type,
                'retention_years' => $years,
            ]);
            $check->delete();
        }
    }

    /**
     * @param  iterable<Model>  $rows
     */
    private function pruneUserRows(
        AuditLogger $audit,
        bool $dryRun,
        iterable $rows,
        string $event,
        int $years,
        CarbonInterface $leftOn,
    ): void {
        if ($leftOn->copy()->addYears($years)->isFuture()) {
            return;
        }

        foreach ($rows as $row) {
            $this->line("{$event} #{$row->getKey()}");
            if ($dryRun) {
                continue;
            }

            $audit->record($event, $row, [
                'retention_years' => $years,
            ]);
            $row->delete();
        }
    }
}
