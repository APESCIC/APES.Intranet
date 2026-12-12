<?php

namespace Modules\Rota\Services;

use App\Core\Audit\AuditLogger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Operations\Models\Site;
use Modules\Operations\Support\Notifier;
use Modules\Rota\Models\RotaWeek;
use Modules\Rota\Models\Shift;
use RuntimeException;

final class RotaArchiver
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function restoreWindowDays(): int
    {
        return max(1, (int) (config('intranet.retention.rota.restore_days') ?: 14));
    }

    public function archiveWeek(RotaWeek $week, User $actor): void
    {
        $week->loadMissing(['site', 'shifts.member']);
        $wasPublished = $week->isPublished();

        DB::transaction(function () use ($week, $actor) {
            $week->forceFill([
                'status_before_archive' => $week->status,
                'status' => RotaWeek::STATUS_ARCHIVED,
                'archived_at' => now(),
                'archived_by' => $actor->getKey(),
            ])->save();

            $this->audit->record('operations.rota_week_archived', $week, [
                'site_id' => $week->site_id,
                'week_start' => $week->week_start->toDateString(),
                'status_before_archive' => $week->status_before_archive,
                'shifts' => $week->shifts->count(),
                'assignments' => $week->shifts->whereNotNull('user_id')->count(),
            ], $actor);
        });

        if ($wasPublished) {
            $this->emailMembers($week, 'Rota withdrawn: '.$week->site->name, [
                'The published rota for '.$week->site->name.', week of '.$week->week_start->format('j F Y').', has been withdrawn by a manager.',
                'You can ignore any shifts you saved from the earlier email.',
            ]);
        }
    }

    /**
     * @return list<RotaWeek>
     */
    public function archiveWeekRange(Site $site, CarbonImmutable $fromWeekStart, CarbonImmutable $toWeekStart, User $actor): array
    {
        $from = $fromWeekStart->startOfWeek(CarbonImmutable::MONDAY);
        $to = $toWeekStart->startOfWeek(CarbonImmutable::MONDAY);
        if ($to->lessThan($from)) {
            throw new RuntimeException('The end week must be on or after the start week.');
        }

        /** @var Collection<int, RotaWeek> $weeks */
        $weeks = RotaWeek::query()
            ->where('site_id', $site->id)
            ->whereDate('week_start', '>=', $from->toDateString())
            ->whereDate('week_start', '<=', $to->toDateString())
            ->orderBy('week_start')
            ->get();

        if ($weeks->isEmpty()) {
            throw new RuntimeException('No rota weeks exist in that range.');
        }

        $archived = [];
        foreach ($weeks as $week) {
            $this->archiveWeek($week, $actor);
            $archived[] = $week->fresh();
        }

        return $archived;
    }

    /**
     * @return list<RotaWeek>
     */
    public function archiveSite(Site $site, User $actor): array
    {
        $weeks = RotaWeek::query()
            ->where('site_id', $site->id)
            ->orderBy('week_start')
            ->get();

        if ($weeks->isEmpty()) {
            throw new RuntimeException('This site has no rota weeks to archive.');
        }

        $archived = [];
        foreach ($weeks as $week) {
            $this->archiveWeek($week, $actor);
            $archived[] = $week->fresh();
        }

        $this->audit->record('operations.rota_site_archived', $site, [
            'site_id' => $site->id,
            'weeks' => count($archived),
        ], $actor);

        return $archived;
    }

    public function restore(RotaWeek $week, User $actor): void
    {
        $week = RotaWeek::withArchived()->findOrFail($week->getKey());
        if (! $week->isArchived()) {
            throw new RuntimeException('This week is not archived.');
        }

        if (! $week->canRestore($this->restoreWindowDays())) {
            throw new RuntimeException('This week can no longer be restored. It was archived more than '.$this->restoreWindowDays().' days ago.');
        }

        $conflict = RotaWeek::query()
            ->where('site_id', $week->site_id)
            ->whereDate('week_start', $week->week_start->toDateString())
            ->exists();

        if ($conflict) {
            throw new RuntimeException('A live rota already exists for this site and week. Archive or remove it before restoring this week.');
        }

        $restoredStatus = $week->status_before_archive ?? RotaWeek::STATUS_DRAFT;
        $wasPublished = $restoredStatus === RotaWeek::STATUS_PUBLISHED;

        DB::transaction(function () use ($week, $actor, $restoredStatus) {
            $week->forceFill([
                'status' => $restoredStatus,
                'archived_at' => null,
                'archived_by' => null,
                'status_before_archive' => null,
            ])->save();

            $this->audit->record('operations.rota_week_restored', $week, [
                'site_id' => $week->site_id,
                'week_start' => $week->week_start->toDateString(),
                'status' => $restoredStatus,
            ], $actor);
        });

        $week->loadMissing(['site', 'shifts.member']);
        if ($wasPublished) {
            $this->emailMembers($week, 'Rota restored: '.$week->site->name, [
                'The rota for '.$week->site->name.', week of '.$week->week_start->format('j F Y').', is published again.',
            ]);
        }
    }

    /**
     * @param  list<string>  $lines
     */
    private function emailMembers(RotaWeek $week, string $subject, array $lines): void
    {
        $week->loadMissing(['site', 'shifts.member']);
        foreach ($week->shifts->whereNotNull('user_id')->groupBy('user_id') as $memberShifts) {
            /** @var Shift $first */
            $first = $memberShifts->first();
            $body = array_merge($lines, []);
            foreach ($memberShifts as $shift) {
                $body[] = '- '.$shift->label();
            }

            Notifier::send([$first->member], $subject, $body, route('rota.index'));
        }
    }
}
