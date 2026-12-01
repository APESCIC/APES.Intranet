<?php

namespace Modules\Learning\Console;

use App\Core\Audit\AuditLogger;
use Illuminate\Console\Command;
use Modules\Learning\Models\Assignment;
use Modules\Learning\Models\AssignmentSubmission;
use Modules\Learning\Models\CourseCompletion;
use Modules\Learning\Models\Enrolment;
use Modules\Learning\Models\GradeItem;
use Modules\Learning\Models\GradeMark;
use Modules\Learning\Models\Lesson;
use Modules\Learning\Models\LessonProgress;
use Modules\Learning\Models\Quiz;
use Modules\Learning\Models\QuizAttempt;

class PruneRetained extends Command
{
    protected $signature = 'learning:prune-retained {--dry-run : List what would be removed without deleting}';

    protected $description = 'Delete Learning enrolments and related learner data past the configured retention windows';

    public function handle(AuditLogger $audit): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $retention = config('intranet.retention.learning', []);

        $enrolmentYears = max(1, (int) ($retention['enrolment_years_after_end'] ?? 6));
        $progressYears = max(1, (int) ($retention['progress_years_after_end'] ?? 6));
        $submissionYears = max(1, (int) ($retention['submission_years_after_end'] ?? 6));
        $gradeYears = max(1, (int) ($retention['grade_years_after_end'] ?? 6));

        $enrolments = Enrolment::query()
            ->where(function ($query): void {
                $query->whereNotNull('ended_at')
                    ->orWhereNotNull('ends_at')
                    ->orWhere('status', Enrolment::STATUS_ENDED);
            })
            ->get()
            ->filter(function (Enrolment $enrolment) use ($enrolmentYears): bool {
                $ended = $enrolment->ended_at ?? $enrolment->ends_at;
                if ($ended === null) {
                    return false;
                }

                return $ended->copy()->addYears($enrolmentYears)->isPast();
            });

        foreach ($enrolments as $enrolment) {
            $ended = $enrolment->ended_at ?? $enrolment->ends_at;
            $this->line("Enrolment #{$enrolment->id} user {$enrolment->user_id} course {$enrolment->course_id} (ended {$ended})");

            $lessonIds = Lesson::query()
                ->whereHas('section', fn ($q) => $q->where('course_id', $enrolment->course_id))
                ->pluck('id');

            if (! $ended->copy()->addYears($progressYears)->isFuture()) {
                $progress = LessonProgress::query()
                    ->where('user_id', $enrolment->user_id)
                    ->whereIn('lesson_id', $lessonIds)
                    ->get();
                foreach ($progress as $row) {
                    $this->line("Lesson progress #{$row->id}");
                    if (! $dryRun) {
                        $audit->record('learning.progress_retention_deleted', $row, [
                            'retention_years' => $progressYears,
                            'enrolment_id' => $enrolment->id,
                        ]);
                        $row->delete();
                    }
                }

                $completions = CourseCompletion::query()
                    ->where('user_id', $enrolment->user_id)
                    ->where('course_id', $enrolment->course_id)
                    ->get();
                foreach ($completions as $row) {
                    $this->line("Course completion #{$row->id}");
                    if (! $dryRun) {
                        $audit->record('learning.progress_retention_deleted', $row, [
                            'retention_years' => $progressYears,
                            'enrolment_id' => $enrolment->id,
                        ]);
                        $row->delete();
                    }
                }

                $quizIds = Quiz::query()->where('course_id', $enrolment->course_id)->pluck('id');
                $attempts = QuizAttempt::query()
                    ->where('user_id', $enrolment->user_id)
                    ->whereIn('quiz_id', $quizIds)
                    ->get();
                foreach ($attempts as $row) {
                    $this->line("Quiz attempt #{$row->id}");
                    if (! $dryRun) {
                        $audit->record('learning.progress_retention_deleted', $row, [
                            'retention_years' => $progressYears,
                            'enrolment_id' => $enrolment->id,
                        ]);
                        $row->delete();
                    }
                }
            }

            if (! $ended->copy()->addYears($submissionYears)->isFuture()) {
                $assignmentIds = Assignment::query()->where('course_id', $enrolment->course_id)->pluck('id');
                $submissions = AssignmentSubmission::query()
                    ->where('user_id', $enrolment->user_id)
                    ->whereIn('assignment_id', $assignmentIds)
                    ->get();
                foreach ($submissions as $row) {
                    $this->line("Assignment submission #{$row->id}");
                    if (! $dryRun) {
                        $audit->record('learning.submission_retention_deleted', $row, [
                            'retention_years' => $submissionYears,
                            'enrolment_id' => $enrolment->id,
                        ]);
                        $row->delete();
                    }
                }
            }

            if (! $ended->copy()->addYears($gradeYears)->isFuture()) {
                $gradeItemIds = GradeItem::query()->where('course_id', $enrolment->course_id)->pluck('id');
                $marks = GradeMark::query()
                    ->where('user_id', $enrolment->user_id)
                    ->whereIn('grade_item_id', $gradeItemIds)
                    ->get();
                foreach ($marks as $row) {
                    $this->line("Grade mark #{$row->id}");
                    if (! $dryRun) {
                        $audit->record('learning.grade_retention_deleted', $row, [
                            'retention_years' => $gradeYears,
                            'enrolment_id' => $enrolment->id,
                        ]);
                        $row->delete();
                    }
                }
            }

            if ($dryRun) {
                continue;
            }

            $audit->record('learning.enrolment_retention_deleted', $enrolment, [
                'user_id' => $enrolment->user_id,
                'course_id' => $enrolment->course_id,
                'ended_at' => $ended?->toIso8601String(),
                'retention_years' => $enrolmentYears,
            ]);
            $enrolment->delete();
        }

        $this->comment('Learning role assignments and course content versions are not pruned yet (no end/archive timestamp on those rows).');
        $this->info($dryRun ? 'Dry run complete.' : 'Learning retention prune complete.');

        return self::SUCCESS;
    }
}
