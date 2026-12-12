<?php

namespace Modules\Rota\Support;

use Modules\Rota\Models\RotaWeek;

final class RotaArchiveSummary
{
    /**
     * @return array{
     *     site_name: string,
     *     week_label: string,
     *     status_label: string,
     *     shift_count: int,
     *     assignment_count: int,
     *     sentence: string
     * }
     */
    public static function forWeek(RotaWeek $week): array
    {
        $week->loadMissing('site');
        $shiftCount = (int) $week->shifts()->count();
        $assignmentCount = (int) $week->shifts()->whereNotNull('user_id')->count();
        $statusLabel = $week->isArchived()
            ? ($week->status_before_archive ?? $week->status)
            : $week->status;
        $weekLabel = $week->week_start->format('j F Y');
        $siteName = $week->site->name ?? 'Site';

        $sentence = sprintf(
            '%s, week of %s (%s): %d shifts, %d assignments.',
            $siteName,
            $weekLabel,
            $statusLabel,
            $shiftCount,
            $assignmentCount,
        );

        return [
            'site_name' => $siteName,
            'week_label' => $weekLabel,
            'status_label' => (string) $statusLabel,
            'shift_count' => $shiftCount,
            'assignment_count' => $assignmentCount,
            'sentence' => $sentence,
        ];
    }
}
