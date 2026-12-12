<?php

namespace Modules\Rota\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Operations\Models\Site;
use Modules\Rota\Models\Shift;

/**
 * Simple agenda list for the rota calendar.
 */
final class RotaCalendarAgenda
{
    /**
     * @return Collection<int, Shift>
     */
    public static function forWeek(Site $site, CarbonImmutable $weekStart, ?RotaOrganisationFilter $filter = null): Collection
    {
        $weekEnd = $weekStart->addDays(6)->endOfDay();

        $shifts = Shift::query()
            ->with(['member', 'site', 'rotaWeek'])
            ->where('site_id', $site->getKey())
            ->where('starts_at', '>=', $weekStart)
            ->where('starts_at', '<=', $weekEnd)
            ->orderBy('starts_at')
            ->get();

        if ($filter === null) {
            return $shifts;
        }

        return $shifts->filter(fn (Shift $shift) => $filter->shiftVisible($shift))->values();
    }
}
