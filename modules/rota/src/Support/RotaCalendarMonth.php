<?php

namespace Modules\Rota\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Operations\Models\Site;
use Modules\Rota\Models\RotaWeek;
use Modules\Rota\Models\Shift;

/**
 * Month grid data for the rota calendar (weeks keep their own publish status).
 */
final class RotaCalendarMonth
{
    /**
     * @return array{
     *     weeks: Collection<string, RotaWeek>,
     *     cells: list<array{date: CarbonImmutable, in_month: bool, shift_count: int, week: ?RotaWeek}>,
     *     focused_week: ?RotaWeek
     * }
     */
    public static function for(Site $site, CarbonImmutable $anchor, ?RotaOrganisationFilter $filter = null): array
    {
        $monthStart = $anchor->startOfMonth();
        $monthEnd = $anchor->endOfMonth();
        $gridStart = $monthStart->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $monthEnd->endOfWeek(CarbonImmutable::SUNDAY);

        $weeks = RotaWeek::query()
            ->with('site')
            ->where('site_id', $site->getKey())
            ->whereDate('week_start', '>=', $gridStart->toDateString())
            ->whereDate('week_start', '<=', $gridEnd->toDateString())
            ->get()
            ->keyBy(fn (RotaWeek $week) => $week->week_start->toDateString());

        $shifts = Shift::query()
            ->whereIn('rota_week_id', $weeks->pluck('id'))
            ->whereDate('starts_at', '>=', $gridStart->toDateString())
            ->whereDate('starts_at', '<=', $gridEnd->toDateString())
            ->get();

        if ($filter !== null) {
            $shifts = $shifts->filter(fn (Shift $shift) => $filter->shiftVisible($shift));
        }

        $countsByDay = [];
        foreach ($shifts as $shift) {
            $key = $shift->starts_at->toDateString();
            $countsByDay[$key] = ($countsByDay[$key] ?? 0) + 1;
        }

        $cells = [];
        for ($day = $gridStart; $day->lessThanOrEqualTo($gridEnd); $day = $day->addDay()) {
            $weekStart = $day->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
            $cells[] = [
                'date' => $day,
                'in_month' => $day->month === $monthStart->month,
                'shift_count' => $countsByDay[$day->toDateString()] ?? 0,
                'week' => $weeks->get($weekStart),
            ];
        }

        $focusedWeekStart = $anchor->startOfWeek(CarbonImmutable::MONDAY)->toDateString();

        return [
            'weeks' => $weeks,
            'cells' => $cells,
            'focused_week' => $weeks->get($focusedWeekStart),
        ];
    }
}
