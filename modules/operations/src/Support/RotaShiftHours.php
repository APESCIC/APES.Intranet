<?php

namespace Modules\Operations\Support;

use Modules\Operations\Models\Shift;

/**
 * Planned length of a rota shift, for week-grid totals.
 */
final class RotaShiftHours
{
    /**
     * Gross minutes between start and end (includes unpaid break when present).
     */
    public static function grossMinutes(Shift $shift): int
    {
        return max(0, (int) $shift->starts_at->diffInMinutes($shift->ends_at));
    }

    /**
     * Unpaid break minutes to subtract from the total (from the linked template when set).
     */
    public static function breakMinutes(Shift $shift): int
    {
        $template = $shift->template;
        if ($template === null) {
            return 0;
        }

        $break = $template->getAttribute('break_minutes');

        return is_numeric($break) ? max(0, (int) $break) : 0;
    }

    /**
     * Planned working minutes after unpaid break.
     */
    public static function plannedMinutes(Shift $shift): int
    {
        return max(0, self::grossMinutes($shift) - self::breakMinutes($shift));
    }

    public static function formatHours(int $minutes): string
    {
        $hours = round($minutes / 60, 1);

        if (abs($hours - (int) $hours) < 0.05) {
            return ((int) $hours).'h';
        }

        return rtrim(rtrim(number_format($hours, 1, '.', ''), '0'), '.').'h';
    }
}
