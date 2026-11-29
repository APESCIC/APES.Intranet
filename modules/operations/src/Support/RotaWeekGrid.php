<?php

namespace Modules\Operations\Support;

use App\Core\Access\AccessMatrix;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Operations\Models\RotaWeek;
use Modules\Operations\Models\Shift;

/**
 * Builds the person-by-day rows for the manager week table.
 */
final class RotaWeekGrid
{
    /**
     * @return array{
     *     days: list<CarbonImmutable>,
     *     rows: list<array{key: string, label: string, subtitle: ?string, user_id: ?int, cells: array<string, list<Shift>>, week_minutes: int, week_hours_label: string}>,
     *     day_minutes: array<string, int>,
     *     day_hours_labels: array<string, string>,
     *     has_overnight: bool
     * }
     */
    public static function forWeek(RotaWeek $week): array
    {
        $week->loadMissing(['site', 'shifts.member', 'shifts.template', 'shifts.checklistRuns.template']);

        $weekStart = CarbonImmutable::parse($week->week_start->toDateString())->startOfDay();
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[] = $weekStart->addDays($i);
        }

        $teamUsers = User::query()
            ->active()
            ->permission(AccessMatrix::INTRANET_ACCESS)
            ->where('team', $week->site->team)
            ->orderBy('name')
            ->get(['id', 'name', 'team', 'job_title']);

        $assignedIds = $week->shifts
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values();

        $extraUsers = User::query()
            ->active()
            ->whereIn('id', $assignedIds->diff($teamUsers->pluck('id')))
            ->orderBy('name')
            ->get(['id', 'name', 'team', 'job_title']);

        $people = $teamUsers->concat($extraUsers)->unique('id')->values();

        $byUserAndDay = [];
        $openByDay = [];
        $hasOvernight = false;

        foreach ($week->shifts as $shift) {
            if (self::isOvernight($shift)) {
                $hasOvernight = true;
            }

            $dayKey = $shift->starts_at->toDateString();
            if ($shift->user_id === null) {
                $openByDay[$dayKey][] = $shift;

                continue;
            }

            $byUserAndDay[$shift->user_id][$dayKey][] = $shift;
        }

        $dayMinutes = [];
        foreach ($days as $day) {
            $dayMinutes[$day->toDateString()] = 0;
        }

        $rows = [];
        foreach ($people as $person) {
            $cells = [];
            $weekMinutes = 0;
            foreach ($days as $day) {
                $key = $day->toDateString();
                $shifts = $byUserAndDay[$person->id][$key] ?? [];
                $cells[$key] = $shifts;
                foreach ($shifts as $shift) {
                    $minutes = RotaShiftHours::plannedMinutes($shift);
                    $weekMinutes += $minutes;
                    $dayMinutes[$key] += $minutes;
                }
            }

            $rows[] = [
                'key' => 'user:'.$person->id,
                'label' => $person->name,
                'subtitle' => $person->primaryRoleLabel() ?: $person->job_title,
                'user_id' => (int) $person->id,
                'cells' => $cells,
                'week_minutes' => $weekMinutes,
                'week_hours_label' => RotaShiftHours::formatHours($weekMinutes),
            ];
        }

        $openCells = [];
        $openWeekMinutes = 0;
        foreach ($days as $day) {
            $key = $day->toDateString();
            $shifts = $openByDay[$key] ?? [];
            $openCells[$key] = $shifts;
            foreach ($shifts as $shift) {
                $minutes = RotaShiftHours::plannedMinutes($shift);
                $openWeekMinutes += $minutes;
                $dayMinutes[$key] += $minutes;
            }
        }

        $rows[] = [
            'key' => 'open',
            'label' => 'Open shifts',
            'subtitle' => 'Unassigned',
            'user_id' => null,
            'cells' => $openCells,
            'week_minutes' => $openWeekMinutes,
            'week_hours_label' => RotaShiftHours::formatHours($openWeekMinutes),
        ];

        $dayHoursLabels = [];
        foreach ($dayMinutes as $key => $minutes) {
            $dayHoursLabels[$key] = RotaShiftHours::formatHours($minutes);
        }

        return [
            'days' => $days,
            'rows' => $rows,
            'day_minutes' => $dayMinutes,
            'day_hours_labels' => $dayHoursLabels,
            'has_overnight' => $hasOvernight,
        ];
    }

    public static function isOvernight(Shift $shift): bool
    {
        return $shift->ends_at->toDateString() !== $shift->starts_at->toDateString();
    }

    /**
     * @param  Collection<int, list<string>>|array<int, list<string>>  $clashes
     * @return list<string>
     */
    public static function flagsFor(Shift $shift, Collection|array $clashes): array
    {
        $flags = [];
        foreach ((is_array($clashes) ? ($clashes[$shift->id] ?? []) : $clashes->get($shift->id, [])) as $clash) {
            $flags[] = $clash;
        }

        return $flags;
    }
}
