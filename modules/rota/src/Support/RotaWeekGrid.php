<?php

namespace Modules\Rota\Support;

use App\Core\Organisation\OrganisationMembership;
use App\Core\Organisation\OrganisationUnit;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Rota\Models\RotaWeek;
use Modules\Rota\Models\Shift;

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
    public static function forWeek(RotaWeek $week, ?RotaCalendarContext $context = null): array
    {
        $week->loadMissing(['site', 'shifts.member', 'shifts.template', 'shifts.checklistRuns.template']);

        $filter = $context !== null ? new RotaOrganisationFilter($context) : null;
        $layout = $context !== null ? $context->layout : RotaCalendarContext::LAYOUT_PERSON;

        $weekStart = CarbonImmutable::parse($week->week_start->toDateString())->startOfDay();
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[] = $weekStart->addDays($i);
        }

        if ($layout === RotaCalendarContext::LAYOUT_TEAM) {
            return self::buildGroupedGrid($week, $days, $filter, 'team');
        }

        if ($layout === RotaCalendarContext::LAYOUT_LOCATION) {
            return self::buildGroupedGrid($week, $days, $filter, 'location');
        }

        $people = RotaCalendarPeople::forWeek($week, $filter);

        $byUserAndDay = [];
        $openByDay = [];
        $hasOvernight = false;

        foreach ($week->shifts as $shift) {
            if ($filter !== null && ! $filter->shiftVisible($shift)) {
                continue;
            }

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
            'layout' => RotaCalendarContext::LAYOUT_PERSON,
        ];
    }

    /**
     * @param  list<CarbonImmutable>  $days
     * @return array{
     *     days: list<CarbonImmutable>,
     *     rows: list<array{key: string, label: string, subtitle: ?string, user_id: ?int, cells: array<string, list<Shift>>, week_minutes: int, week_hours_label: string}>,
     *     day_minutes: array<string, int>,
     *     day_hours_labels: array<string, string>,
     *     has_overnight: bool,
     *     layout: string
     * }
     */
    private static function buildGroupedGrid(RotaWeek $week, array $days, ?RotaOrganisationFilter $filter, string $mode): array
    {
        $groups = [];
        $openByDay = [];
        $hasOvernight = false;
        $dayMinutes = [];
        foreach ($days as $day) {
            $dayMinutes[$day->toDateString()] = 0;
        }

        foreach ($week->shifts as $shift) {
            if ($filter !== null && ! $filter->shiftVisible($shift)) {
                continue;
            }

            if (self::isOvernight($shift)) {
                $hasOvernight = true;
            }

            $dayKey = $shift->starts_at->toDateString();

            if ($shift->user_id === null) {
                $openByDay[$dayKey][] = $shift;

                continue;
            }

            $groupKey = $mode === 'team'
                ? self::teamLabelForUser($shift->member)
                : self::locationLabelForShift($shift);

            $groups[$groupKey][$dayKey][] = $shift;
        }

        ksort($groups);

        $rows = [];
        foreach ($groups as $label => $byDay) {
            $cells = [];
            $weekMinutes = 0;
            foreach ($days as $day) {
                $key = $day->toDateString();
                $shifts = $byDay[$key] ?? [];
                $cells[$key] = $shifts;
                foreach ($shifts as $shift) {
                    $minutes = RotaShiftHours::plannedMinutes($shift);
                    $weekMinutes += $minutes;
                    $dayMinutes[$key] += $minutes;
                }
            }

            $rows[] = [
                'key' => ($mode === 'team' ? 'team:' : 'location:').md5($label),
                'label' => $label,
                'subtitle' => $mode === 'team' ? 'Team' : 'Location',
                'user_id' => null,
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
            'layout' => $mode === 'team' ? RotaCalendarContext::LAYOUT_TEAM : RotaCalendarContext::LAYOUT_LOCATION,
        ];
    }

    private static function teamLabelForUser(?User $user): string
    {
        if ($user === null) {
            return 'Unknown team';
        }

        $primary = OrganisationMembership::query()
            ->open()
            ->where('user_id', $user->getKey())
            ->where('is_primary', true)
            ->with('unit')
            ->first();

        if ($primary === null) {
            return $user->team ?? 'Unknown team';
        }

        return $primary->unit->name ?? $user->team ?? 'Unknown team';
    }

    private static function locationLabelForShift(Shift $shift): string
    {
        $orgSite = OrganisationUnit::query()
            ->ofType(OrganisationUnitType::Site)
            ->active()
            ->where('name', $shift->site->name ?? '')
            ->first();

        if ($orgSite === null) {
            return self::locationFromRole($shift->role) ?? ($shift->site->name ?? 'Site');
        }

        $locations = OrganisationUnit::query()
            ->ofType(OrganisationUnitType::InternalLocation)
            ->active()
            ->where('parent_id', $orgSite->getKey())
            ->orderBy('name')
            ->get();

        foreach ($locations as $location) {
            if (str_contains($shift->role, $location->name)) {
                return $location->name;
            }
        }

        return self::locationFromRole($shift->role) ?? 'General';
    }

    private static function locationFromRole(string $role): ?string
    {
        if (! str_contains($role, ' · ')) {
            return null;
        }

        return trim(explode(' · ', $role, 2)[0]);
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
