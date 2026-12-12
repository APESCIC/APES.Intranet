<?php

namespace Modules\Rota\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Modules\Operations\Models\Site;
use Modules\Rota\Models\RotaWeek;

/**
 * Query-string state for the rota calendar (view, anchor date, layout and org filters).
 */
final class RotaCalendarContext
{
    public const VIEW_WEEK = 'week';

    public const VIEW_MONTH = 'month';

    public const VIEW_DAY = 'day';

    public const VIEW_AGENDA = 'agenda';

    public const LAYOUT_PERSON = 'person';

    public const LAYOUT_TEAM = 'team';

    public const LAYOUT_LOCATION = 'location';

    /**
     * @param  array{
     *     division?: int|null,
     *     department?: int|null,
     *     team?: int|null,
     *     org_site?: int|null,
     *     internal_location?: int|null
     * }  $orgFilters
     */
    public function __construct(
        public readonly Site $site,
        public readonly string $view,
        public readonly CarbonImmutable $anchorDate,
        public readonly string $layout,
        public readonly array $orgFilters,
    ) {}

    public static function fromRequest(Request $request, Site $site): self
    {
        $view = (string) $request->query('view', self::VIEW_WEEK);
        if (! in_array($view, [self::VIEW_WEEK, self::VIEW_MONTH, self::VIEW_DAY, self::VIEW_AGENDA], true)) {
            $view = self::VIEW_WEEK;
        }

        $layout = (string) $request->query('layout', self::LAYOUT_PERSON);
        if (! in_array($layout, [self::LAYOUT_PERSON, self::LAYOUT_TEAM, self::LAYOUT_LOCATION], true)) {
            $layout = self::LAYOUT_PERSON;
        }

        $anchor = $request->query('date');
        $anchorDate = $anchor !== null && $anchor !== ''
            ? CarbonImmutable::parse((string) $anchor)->startOfDay()
            : CarbonImmutable::now()->startOfDay();

        $orgFilters = [
            'division' => self::nullableInt($request->query('division')),
            'department' => self::nullableInt($request->query('department')),
            'team' => self::nullableInt($request->query('team')),
            'org_site' => self::nullableInt($request->query('org_site')),
            'internal_location' => self::nullableInt($request->query('internal_location')),
        ];

        return new self($site, $view, $anchorDate, $layout, $orgFilters);
    }

    public static function fromWeek(RotaWeek $week, string $view = self::VIEW_WEEK): self
    {
        return new self(
            $week->site,
            $view,
            CarbonImmutable::parse($week->week_start->toDateString())->startOfDay(),
            self::LAYOUT_PERSON,
            ['division' => null, 'department' => null, 'team' => null, 'org_site' => null, 'internal_location' => null],
        );
    }

    public function weekStart(): CarbonImmutable
    {
        return $this->anchorDate->startOfWeek(CarbonImmutable::MONDAY);
    }

    public function monthStart(): CarbonImmutable
    {
        return $this->anchorDate->startOfMonth();
    }

    public function monthEnd(): CarbonImmutable
    {
        return $this->anchorDate->endOfMonth();
    }

    public function withView(string $view): self
    {
        return new self($this->site, $view, $this->anchorDate, $this->layout, $this->orgFilters);
    }

    public function withAnchor(CarbonImmutable $date): self
    {
        return new self($this->site, $this->view, $date->startOfDay(), $this->layout, $this->orgFilters);
    }

    public function withLayout(string $layout): self
    {
        return new self($this->site, $this->view, $this->anchorDate, $layout, $this->orgFilters);
    }

    /**
     * @return array<string, int|string|null>
     */
    public function toQuery(): array
    {
        $query = [
            'site' => $this->site->getKey(),
            'view' => $this->view,
            'date' => $this->anchorDate->toDateString(),
            'layout' => $this->layout,
        ];

        foreach ($this->orgFilters as $key => $value) {
            if ($value !== null) {
                $query[$key] = $value;
            }
        }

        return $query;
    }

    public function hasOrgFilters(): bool
    {
        foreach ($this->orgFilters as $value) {
            if ($value !== null) {
                return true;
            }
        }

        return false;
    }

    private static function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
