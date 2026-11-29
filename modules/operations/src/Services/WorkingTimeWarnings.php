<?php

namespace Modules\Operations\Services;

use Illuminate\Support\Collection;
use Modules\Operations\Models\RotaWeek;
use Modules\Operations\Models\Shift;
use Modules\Operations\Support\RotaShiftHours;

/**
 * Warns (does not block) when a planned week may break the main adult UK
 * Working Time rest rules: a 20-minute break in shifts over 6 hours, 11 hours
 * between shifts, and 48 hours in the week.
 */
final class WorkingTimeWarnings
{
    public const GUIDANCE = 'These Working Time warnings are guidance for planning, not legal advice. Adults can opt out of the 48-hour average weekly limit in writing; the intranet does not store that opt-out.';

    /**
     * @return list<string>
     */
    public function forShift(Shift $shift, RotaWeek $week): array
    {
        if ($shift->user_id === null) {
            return [];
        }

        $warnings = [];
        $grossMinutes = RotaShiftHours::grossMinutes($shift);
        $breakMinutes = RotaShiftHours::breakMinutes($shift);

        if ($grossMinutes > 6 * 60 && $breakMinutes < 20) {
            $warnings[] = 'No 20-minute break planned for a shift longer than 6 hours';
        }

        $samePerson = $week->shifts
            ->where('user_id', $shift->user_id)
            ->sortBy(fn (Shift $other) => $other->starts_at->timestamp)
            ->values();

        foreach ($samePerson as $index => $other) {
            if ($other->id === $shift->id) {
                $previous = $samePerson->get($index - 1);
                if ($previous instanceof Shift) {
                    $gapMinutes = (int) $previous->ends_at->diffInMinutes($shift->starts_at);
                    if ($gapMinutes < 11 * 60) {
                        $warnings[] = 'Fewer than 11 hours rest after the previous shift';
                    }
                }
                break;
            }
        }

        $weekMinutes = $samePerson->sum(fn (Shift $other) => RotaShiftHours::plannedMinutes($other));
        if ($weekMinutes > 48 * 60) {
            $warnings[] = 'More than 48 hours planned in this week';
        }

        return array_values(array_unique($warnings));
    }

    /**
     * @return Collection<int, non-empty-list<string>> Shift id => warnings
     */
    public function forWeek(RotaWeek $week): Collection
    {
        $week->loadMissing(['shifts.template', 'shifts.member']);

        return $week->shifts
            ->mapWithKeys(fn (Shift $shift) => [$shift->id => $this->forShift($shift, $week)])
            ->filter(fn (array $warnings) => $warnings !== []);
    }

    /**
     * Flat list of unique week-level messages for the banner.
     *
     * @return list<string>
     */
    public function summariesForWeek(RotaWeek $week): array
    {
        $messages = [];
        foreach ($this->forWeek($week) as $warnings) {
            foreach ($warnings as $warning) {
                $messages[] = $warning;
            }
        }

        return array_values(array_unique($messages));
    }
}
