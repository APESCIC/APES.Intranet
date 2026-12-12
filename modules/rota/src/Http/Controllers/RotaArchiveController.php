<?php

namespace Modules\Rota\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Operations\Models\Site;
use Modules\Operations\Support\TeamAccess;
use Modules\Rota\Models\RotaWeek;
use Modules\Rota\RotaPermissions;
use Modules\Rota\Services\RotaArchiver;
use RuntimeException;

class RotaArchiveController
{
    public function archiveWeek(Request $request, RotaWeek $week, RotaArchiver $archiver): RedirectResponse
    {
        $this->authoriseArchiveWeek($request, $week);
        $request->validate(['confirm' => ['accepted']]);

        try {
            $archiver->archiveWeek($week, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['archive' => $e->getMessage()]);
        }

        return back()->with('status', 'Rota week archived. You can start a new draft for the same week when you are ready.');
    }

    public function archiveRange(Request $request, RotaArchiver $archiver): RedirectResponse
    {
        $data = $request->validate([
            'site_id' => ['required', 'integer', Rule::exists('operations_sites', 'id')],
            'from_week' => ['required', 'date'],
            'to_week' => ['required', 'date'],
            'confirm' => ['accepted'],
        ]);

        $site = Site::query()->findOrFail($data['site_id']);
        $this->authoriseArchiveWeek($request, null, $site);

        try {
            $count = count($archiver->archiveWeekRange(
                $site,
                CarbonImmutable::parse($data['from_week']),
                CarbonImmutable::parse($data['to_week']),
                $request->user(),
            ));
        } catch (RuntimeException $e) {
            return back()->withErrors(['archive' => $e->getMessage()])->withInput();
        }

        return back()->with('status', $count === 1 ? '1 rota week archived.' : $count.' rota weeks archived.');
    }

    public function archiveSite(Request $request, RotaArchiver $archiver): RedirectResponse
    {
        abort_unless($request->user()->can(RotaPermissions::MANAGE_ALL), 403);

        $data = $request->validate([
            'site_id' => ['required', 'integer', Rule::exists('operations_sites', 'id')],
            'confirm' => ['accepted'],
        ]);

        $site = Site::query()->findOrFail($data['site_id']);
        abort_unless(TeamAccess::canManageSite($request->user(), $site, RotaPermissions::MANAGE), 403);

        try {
            $count = count($archiver->archiveSite($site, $request->user()));
        } catch (RuntimeException $e) {
            return back()->withErrors(['archive' => $e->getMessage()])->withInput();
        }

        return back()->with('status', $count === 1 ? '1 rota week archived for this site.' : $count.' rota weeks archived for this site.');
    }

    public function restoreWeek(Request $request, int $week, RotaArchiver $archiver): RedirectResponse
    {
        $archived = RotaWeek::withArchived()->findOrFail($week);
        $archived->loadMissing('site');
        abort_unless(TeamAccess::canManageSite($request->user(), $archived->site, RotaPermissions::MANAGE), 403);
        $request->validate(['confirm' => ['accepted']]);

        try {
            $archiver->restore($archived, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['archive' => $e->getMessage()]);
        }

        return redirect()->route('rota.calendar', [
            'site' => $archived->site_id,
            'view' => 'week',
            'date' => $archived->week_start->toDateString(),
        ])->with('status', 'Rota week restored.');
    }

    private function authoriseArchiveWeek(Request $request, ?RotaWeek $week, ?Site $site = null): void
    {
        $site ??= $week?->site;
        abort_if($site === null && $week !== null, 404);
        if ($week !== null) {
            $week->loadMissing('site');
            $site = $week->site;
        }

        abort_unless($site !== null && TeamAccess::canManageSite($request->user(), $site, RotaPermissions::MANAGE), 403);
    }
}
