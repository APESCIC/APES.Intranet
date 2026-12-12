<?php

namespace Modules\Rota\Support;

use Carbon\CarbonImmutable;

/**
 * Builds previous, next and today URLs for the rota calendar date changer.
 */
final class RotaCalendarNavigation
{
    /**
     * @return array{
     *     prev: array<string, int|string|null>,
     *     next: array<string, int|string|null>,
     *     today: array<string, int|string|null>,
     *     label: string
     * }
     */
    public static function for(RotaCalendarContext $context): array
    {
        return match ($context->view) {
            RotaCalendarContext::VIEW_MONTH => [
                'prev' => $context->withAnchor($context->anchorDate->subMonthNoOverflow())->toQuery(),
                'next' => $context->withAnchor($context->anchorDate->addMonthNoOverflow())->toQuery(),
                'today' => $context->withAnchor(CarbonImmutable::now())->toQuery(),
                'label' => $context->anchorDate->format('F Y'),
            ],
            RotaCalendarContext::VIEW_DAY => [
                'prev' => $context->withAnchor($context->anchorDate->subDay())->toQuery(),
                'next' => $context->withAnchor($context->anchorDate->addDay())->toQuery(),
                'today' => $context->withAnchor(CarbonImmutable::now())->toQuery(),
                'label' => $context->anchorDate->format('l j F Y'),
            ],
            RotaCalendarContext::VIEW_AGENDA => [
                'prev' => $context->withAnchor($context->weekStart()->subWeek())->toQuery(),
                'next' => $context->withAnchor($context->weekStart()->addWeek())->toQuery(),
                'today' => $context->withAnchor(CarbonImmutable::now())->toQuery(),
                'label' => 'Week of '.$context->weekStart()->format('j F Y'),
            ],
            default => [
                'prev' => $context->withAnchor($context->weekStart()->subWeek())->toQuery(),
                'next' => $context->withAnchor($context->weekStart()->addWeek())->toQuery(),
                'today' => $context->withAnchor(CarbonImmutable::now())->toQuery(),
                'label' => 'Week of '.$context->weekStart()->format('j F Y'),
            ],
        };
    }
}
