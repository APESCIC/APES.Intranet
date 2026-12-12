<?php

namespace Modules\Rota\Http\Controllers;

use App\Core\Access\AccessMatrix;
use App\Core\Audit\AuditLogger;
use App\Core\Hr\Contracts\ApprovedLeaveLookup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Operations\Models\Site;
use Modules\Operations\Support\TeamAccess;
use Modules\Rota\Models\RotaWeek;
use Modules\Rota\Models\Shift;
use Modules\Rota\Models\ShiftRequest;
use Modules\Rota\Models\ShiftTemplate;
use Modules\Rota\RotaPermissions;
use Modules\Rota\Services\ClashDetector;
use Modules\Rota\Services\RotaBuilder;
use Modules\Rota\Services\RotaPublisher;
use Modules\Rota\Services\WorkingTimeWarnings;
use Modules\Rota\Support\RotaCalendarAgenda;
use Modules\Rota\Support\RotaCalendarContext;
use Modules\Rota\Support\RotaCalendarMonth;
use Modules\Rota\Support\RotaCalendarNavigation;
use Modules\Rota\Support\RotaCalendarOrganisationOptions;
use Modules\Rota\Support\RotaOrganisationFilter;
use Modules\Rota\Support\RotaShiftHours;
use Modules\Rota\Support\RotaWeekGrid;
use Modules\Rota\Support\ShiftClaimAccess;
use RuntimeException;

class RotaController
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $sites = TeamAccess::manageableSites($user, RotaPermissions::MANAGE);

        if ($user->can(RotaPermissions::MANAGE)
            && $sites->isNotEmpty()
            && ! $request->boolean('skip_week_redirect')) {
            $weekStart = now()->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
            $weeksBySite = RotaWeek::query()
                ->whereIn('site_id', $sites->pluck('id'))
                ->whereDate('week_start', $weekStart)
                ->get()
                ->keyBy(fn (RotaWeek $rotaWeek) => (int) $rotaWeek->site_id);

            foreach ($sites as $site) {
                $week = $weeksBySite->get((int) $site->getKey());
                if ($week !== null) {
                    return redirect()->route('rota.calendar', [
                        'site' => $site->getKey(),
                        'view' => RotaCalendarContext::VIEW_WEEK,
                        'date' => $weekStart,
                    ]);
                }
            }

            if ($sites->isNotEmpty()) {
                return redirect()->route('rota.calendar', [
                    'site' => $sites->first()->getKey(),
                    'view' => RotaCalendarContext::VIEW_WEEK,
                    'date' => $weekStart,
                ]);
            }
        }

        return view('rota::rota.index', [
            'myShifts' => Shift::query()
                ->published()
                ->with(['site', 'checklistRuns.template'])
                ->where('user_id', $user->getKey())
                ->where('ends_at', '>=', now()->startOfDay())
                ->orderBy('starts_at')
                ->limit(50)
                ->get(),
            'sites' => $sites,
            'canManageRota' => $user->can(RotaPermissions::MANAGE),
            'weeks' => RotaWeek::query()
                ->with('site')
                ->withCount(['shifts', 'shifts as open_shifts_count' => fn ($q) => $q->whereNull('user_id')])
                ->whereIn('site_id', $sites->pluck('id'))
                ->where('week_start', '>=', now()->subWeeks(4)->toDateString())
                ->orderByDesc('week_start')
                ->get(),
        ]);
    }

    public function storeWeek(Request $request, RotaBuilder $builder): RedirectResponse
    {
        $data = $request->validate([
            'site_id' => ['required', 'integer', Rule::exists('operations_sites', 'id')],
            'week_of' => ['required', 'date'],
        ]);

        $site = Site::query()->findOrFail($data['site_id']);
        abort_unless(TeamAccess::canManageSite($request->user(), $site, RotaPermissions::MANAGE), 403);

        try {
            $week = $builder->createWeekFromTemplates($site, CarbonImmutable::parse($data['week_of']), $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['week_of' => $e->getMessage()])->withInput();
        }

        return redirect()->route('rota.calendar', [
            'site' => $week->site_id,
            'view' => RotaCalendarContext::VIEW_WEEK,
            'date' => $week->week_start->toDateString(),
        ])->with('status', 'Draft rota created from the templates.');
    }

    public function showWeek(Request $request, RotaWeek $week, ClashDetector $clashes, WorkingTimeWarnings $workingTime): View|RedirectResponse
    {
        $this->authoriseView($request, $week);

        $week->loadMissing('site');
        $context = RotaCalendarContext::fromWeek($week, (string) $request->query('view', RotaCalendarContext::VIEW_WEEK));

        $calendarRequest = $request->duplicate()->merge(array_merge(
            $context->toQuery(),
            $request->only(['layout', 'division', 'department', 'team', 'org_site', 'internal_location']),
        ));

        return $this->calendar($calendarRequest, $clashes, $workingTime);
    }

    public function calendar(Request $request, ClashDetector $clashes, WorkingTimeWarnings $workingTime): View|RedirectResponse
    {
        $user = $request->user();
        $sites = TeamAccess::viewableSites($user);

        if ($sites->isEmpty()) {
            return view('rota::rota.index', [
                'myShifts' => collect(),
                'sites' => collect(),
                'canManageRota' => $user->can(RotaPermissions::MANAGE),
                'weeks' => collect(),
            ]);
        }

        $siteId = (int) $request->query('site', $sites->first()->getKey());
        $site = $sites->firstWhere('id', $siteId) ?? $sites->first();
        abort_unless(TeamAccess::canViewSite($user, $site), 403);

        $context = RotaCalendarContext::fromRequest($request, $site);
        $filter = new RotaOrganisationFilter($context);
        $navigation = RotaCalendarNavigation::for($context);
        $canEdit = TeamAccess::canManageSite($user, $site, RotaPermissions::MANAGE);
        $canArchiveSite = $canEdit && $user->can(RotaPermissions::MANAGE_ALL);

        $weekStart = $context->weekStart();
        $week = RotaWeek::query()
            ->where('site_id', $site->getKey())
            ->whereDate('week_start', $weekStart->toDateString())
            ->first();

        $archivedWeek = null;
        if ($week === null && $canEdit) {
            $archivedWeek = RotaWeek::withArchived()
                ->where('site_id', $site->getKey())
                ->whereDate('week_start', $weekStart->toDateString())
                ->whereNotNull('archived_at')
                ->first();
        }

        $weekPayload = null;
        if ($week !== null) {
            $week->load(['site', 'shifts.member', 'shifts.template', 'shifts.checklistRuns.template']);
            $weekPayload = [
                'week' => $week,
                'clashes' => $clashes->forWeek($week),
                'workingTimeWarnings' => $workingTime->forWeek($week),
                'workingTimeSummaries' => $workingTime->summariesForWeek($week),
                'workingTimeGuidance' => WorkingTimeWarnings::GUIDANCE,
                'grid' => RotaWeekGrid::forWeek($week, $context),
                'templates' => ShiftTemplate::query()
                    ->where('site_id', $week->site_id)
                    ->where('active', true)
                    ->orderBy('weekday')
                    ->orderBy('starts_at')
                    ->get(),
                'members' => User::query()->active()->permission(AccessMatrix::INTRANET_ACCESS)->orderBy('name')->get(['id', 'name', 'team']),
            ];
        }

        $month = null;
        if ($context->view === RotaCalendarContext::VIEW_MONTH) {
            $month = RotaCalendarMonth::for($site, $context->anchorDate, $filter);
        }

        $agenda = null;
        if ($context->view === RotaCalendarContext::VIEW_AGENDA) {
            $agenda = RotaCalendarAgenda::forWeek($site, $weekStart, $filter);
        }

        $dayGrid = null;
        if ($context->view === RotaCalendarContext::VIEW_DAY && $weekPayload !== null) {
            $dayGrid = $this->dayGridForDate($weekPayload['grid'], $context->anchorDate);
        }

        $claimAccess = app(ShiftClaimAccess::class);
        $pendingClaimShiftIds = ShiftRequest::query()
            ->where('requester_id', $user->getKey())
            ->where('status', ShiftRequest::STATUS_PENDING)
            ->pluck('shift_id');

        return view('rota::rota.calendar', [
            'sites' => $sites,
            'site' => $site,
            'context' => $context,
            'navigation' => $navigation,
            'canEdit' => $canEdit,
            'canArchiveSite' => $canArchiveSite,
            'canManageRota' => $user->can(RotaPermissions::MANAGE),
            'archivedWeek' => $archivedWeek,
            'week' => $week,
            'orgOptions' => $canEdit ? RotaCalendarOrganisationOptions::all() : [],
            'weekPayload' => $weekPayload,
            'month' => $month,
            'agenda' => $agenda,
            'dayGrid' => $dayGrid,
            'publishWeek' => $context->view === RotaCalendarContext::VIEW_MONTH
                ? ($month['focused_week'] ?? null)
                : $week,
            'claimAccess' => $claimAccess,
            'pendingClaimShiftIds' => $pendingClaimShiftIds,
        ]);
    }

    public function storeShift(Request $request, RotaWeek $week, AuditLogger $audit, ApprovedLeaveLookup $leave, ClashDetector $clashes, WorkingTimeWarnings $workingTime): RedirectResponse
    {
        $this->authoriseManage($request, $week);

        $data = $request->validate([
            'shift_template_id' => ['nullable', 'integer', Rule::exists('operations_shift_templates', 'id')],
            'role' => ['required_without:shift_template_id', 'nullable', 'string', 'max:120'],
            'starts_at' => ['required_without:shift_template_id', 'nullable', 'date'],
            'ends_at' => ['required_without:shift_template_id', 'nullable', 'date'],
            'day' => ['nullable', 'date'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);

        $templateId = $data['shift_template_id'] ?? null;
        $role = $data['role'] ?? null;
        $startsAt = isset($data['starts_at']) ? CarbonImmutable::parse($data['starts_at']) : null;
        $endsAt = isset($data['ends_at']) ? CarbonImmutable::parse($data['ends_at']) : null;

        if ($templateId !== null) {
            $template = ShiftTemplate::query()->findOrFail($templateId);
            abort_unless((int) $template->site_id === (int) $week->site_id && $template->active, 403);

            $day = isset($data['day'])
                ? CarbonImmutable::parse($data['day'])->startOfDay()
                : CarbonImmutable::parse($week->week_start)->addDays($template->weekday - 1);
            $startsAt = $day->setTimeFromTimeString($template->starts_at);
            $endsAt = $day->setTimeFromTimeString($template->ends_at);
            if ($endsAt->lessThanOrEqualTo($startsAt)) {
                $endsAt = $endsAt->addDay();
            }
            $role = $template->role;
        }

        abort_if($startsAt === null || $endsAt === null || $role === null, 422);
        abort_unless($endsAt->greaterThan($startsAt), 422);

        $userId = $data['user_id'] ?? null;
        if ($userId !== null && $leave->overlaps((int) $userId, $startsAt, $endsAt)) {
            return back()->withErrors([
                'user_id' => 'That person has approved leave covering this shift.',
            ])->withInput();
        }

        $shift = $week->shifts()->create([
            'site_id' => $week->site_id,
            'shift_template_id' => $templateId,
            'role' => $role,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'user_id' => $userId,
        ]);
        $audit->record('operations.shift_added', $shift, ['rota_week_id' => $week->id, 'user_id' => $shift->user_id]);

        $week->load(['shifts.template', 'shifts.member']);
        $found = $userId !== null ? $clashes->forShift($shift) : [];
        $wtr = $userId !== null ? $workingTime->forShift($shift->fresh(['template']), $week) : [];

        return back()->with('status', $this->shiftStatusMessage('Shift added', $found, $wtr));
    }

    public function updateShift(Request $request, Shift $shift, AuditLogger $audit, ClashDetector $clashes, ApprovedLeaveLookup $leave, WorkingTimeWarnings $workingTime): RedirectResponse
    {
        $week = $shift->rotaWeek;
        $this->authoriseManage($request, $week);

        $data = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'role' => ['sometimes', 'string', 'max:120'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date'],
        ]);

        $startsAt = isset($data['starts_at']) ? CarbonImmutable::parse($data['starts_at']) : $shift->starts_at;
        $endsAt = isset($data['ends_at']) ? CarbonImmutable::parse($data['ends_at']) : $shift->ends_at;
        abort_unless($endsAt->greaterThan($startsAt), 422);

        $userId = array_key_exists('user_id', $data) ? $data['user_id'] : $shift->user_id;
        if ($userId !== null && $leave->overlaps((int) $userId, $startsAt, $endsAt)) {
            return back()->withErrors([
                'user_id' => 'That person has approved leave covering this shift.',
            ])->withInput();
        }

        $before = $shift->user_id;
        $payload = [
            'user_id' => $userId,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ];
        if (isset($data['role'])) {
            $payload['role'] = $data['role'];
        }

        $shift->update($payload);
        $audit->record('operations.shift_assigned', $shift, [
            'from_user_id' => $before,
            'to_user_id' => $shift->user_id,
            'role' => $shift->role,
            'starts_at' => $shift->starts_at->toDateTimeString(),
            'ends_at' => $shift->ends_at->toDateTimeString(),
        ]);

        $week->load(['shifts.template', 'shifts.member']);
        $found = $clashes->forShift($shift);
        $wtr = $workingTime->forShift($shift->fresh(['template']), $week);

        return back()->with('status', $this->shiftStatusMessage('Shift saved', $found, $wtr));
    }

    public function destroyShift(Request $request, Shift $shift, AuditLogger $audit): RedirectResponse
    {
        $this->authoriseManage($request, $shift->rotaWeek);

        $audit->record('operations.shift_removed', $shift, ['rota_week_id' => $shift->rota_week_id, 'user_id' => $shift->user_id]);
        $shift->delete();

        return back()->with('status', 'Shift removed.');
    }

    public function exportWeek(Request $request, RotaWeek $week, AuditLogger $audit): Response
    {
        $this->authoriseView($request, $week);

        $week->load(['site', 'shifts.member']);
        $shifts = $week->shifts
            ->sortBy(fn (Shift $shift) => $shift->starts_at->format('Y-m-d H:i').'|'.$shift->role)
            ->values();

        $lines = ['Person,Role,Day,Start,End,Site'];
        foreach ($shifts as $shift) {
            $lines[] = implode(',', [
                self::csvField($shift->member !== null ? $shift->member->name : 'Open'),
                self::csvField($shift->role),
                self::csvField($shift->starts_at->format('Y-m-d')),
                self::csvField($shift->starts_at->format('H:i')),
                self::csvField($shift->ends_at->format('H:i')),
                self::csvField($week->site->name),
            ]);
        }

        $audit->record('operations.rota_week_exported', $week, [
            'shifts' => $shifts->count(),
            'site_id' => $week->site_id,
        ]);

        $filename = 'rota-week-'.$week->week_start->format('Y-m-d').'-'.$week->id.'.csv';

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function copyWeek(Request $request, RotaWeek $week, RotaBuilder $builder): RedirectResponse
    {
        $this->authoriseManage($request, $week);

        try {
            $result = $builder->copyWeek($week, $request->user());
        } catch (RuntimeException $e) {
            $existing = RotaWeek::query()
                ->where('site_id', $week->site_id)
                ->whereDate('week_start', CarbonImmutable::parse($week->week_start->toDateString())->addWeek())
                ->first();

            return back()
                ->withErrors(['copy' => $e->getMessage()])
                ->with('existing_week_id', $existing?->id);
        }

        $status = 'Draft week copied for the week of '.$result['week']->week_start->format('j F Y').'.';
        if ($result['left_off'] !== []) {
            $status .= ' Left open because of approved leave: '.implode('; ', $result['left_off']).'.';
        }

        return redirect()
            ->route('rota.calendar', [
                'site' => $result['week']->site_id,
                'view' => RotaCalendarContext::VIEW_WEEK,
                'date' => $result['week']->week_start->toDateString(),
            ])
            ->with('status', $status);
    }

    public function copyDay(Request $request, RotaWeek $week, RotaBuilder $builder): RedirectResponse
    {
        $this->authoriseManage($request, $week);

        $data = $request->validate([
            'from_day' => ['required', 'date'],
            'to_day' => ['required', 'date', 'different:from_day'],
        ]);

        try {
            $result = $builder->copyDay(
                $week,
                CarbonImmutable::parse($data['from_day']),
                CarbonImmutable::parse($data['to_day']),
                $request->user(),
            );
        } catch (RuntimeException $e) {
            return back()->withErrors(['copy_day' => $e->getMessage()])->withInput();
        }

        $status = $result['copied'] === 1
            ? 'Copied 1 shift to the other day.'
            : 'Copied '.$result['copied'].' shifts to the other day.';
        if ($result['left_off'] !== []) {
            $status .= ' Left open because of approved leave: '.implode('; ', $result['left_off']).'.';
        }

        return back()->with('status', $status);
    }

    public function publish(Request $request, RotaWeek $week, RotaPublisher $publisher): RedirectResponse
    {
        $this->authoriseManage($request, $week);

        $publisher->publish($week, $request->user());

        return back()->with('status', 'Rota published. Members with shifts have been emailed.');
    }

    /**
     * @param  array{
     *     days: list<CarbonImmutable>,
     *     rows: list<array<string, mixed>>,
     *     day_minutes: array<string, int>,
     *     day_hours_labels: array<string, string>,
     *     has_overnight: bool,
     *     layout?: string
     * }  $grid
     * @return array<string, mixed>
     */
    private function dayGridForDate(array $grid, CarbonImmutable $date): array
    {
        $dayKey = $date->toDateString();
        $day = collect($grid['days'])->first(fn (CarbonImmutable $d) => $d->toDateString() === $dayKey);
        if ($day === null) {
            return [
                'date' => $date,
                'rows' => [],
                'day_hours_label' => '0h',
            ];
        }

        $rows = [];
        foreach ($grid['rows'] as $row) {
            $shifts = $row['cells'][$dayKey] ?? [];
            $minutes = 0;
            foreach ($shifts as $shift) {
                $minutes += RotaShiftHours::plannedMinutes($shift);
            }
            $rows[] = [
                'key' => $row['key'],
                'label' => $row['label'],
                'subtitle' => $row['subtitle'],
                'shifts' => $shifts,
                'hours_label' => RotaShiftHours::formatHours($minutes),
            ];
        }

        return [
            'date' => $day,
            'rows' => $rows,
            'day_hours_label' => $grid['day_hours_labels'][$dayKey] ?? '0h',
        ];
    }

    private function authoriseView(Request $request, ?RotaWeek $week): void
    {
        abort_if($week === null, 404);
        $week->loadMissing('site');
        abort_unless(TeamAccess::canViewSite($request->user(), $week->site), 403);
    }

    private function authoriseManage(Request $request, ?RotaWeek $week): void
    {
        abort_if($week === null, 404);
        $week->loadMissing('site');
        abort_unless(TeamAccess::canManageSite($request->user(), $week->site, RotaPermissions::MANAGE), 403);
    }

    /**
     * @param  list<string>  $clashes
     * @param  list<string>  $workingTime
     */
    private function shiftStatusMessage(string $prefix, array $clashes, array $workingTime): string
    {
        $parts = [];
        if ($clashes !== []) {
            $parts[] = 'clash: '.implode('; ', $clashes);
        }
        if ($workingTime !== []) {
            $parts[] = 'Working Time warning: '.implode('; ', $workingTime);
        }

        return $parts === []
            ? $prefix.'.'
            : $prefix.' with a '.implode(' · ', $parts).'.';
    }

    private static function csvField(?string $value): string
    {
        $value ??= '';

        return '"'.str_replace('"', '""', $value).'"';
    }
}
