<?php

namespace Modules\Rota\Http\Controllers;

use App\Core\Organisation\DirectoryOrganisationScope;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Rota\Models\Roster;
use Modules\Rota\Models\RosterMember;
use Modules\Rota\RotaPermissions;
use Modules\Rota\Services\RosterMembers;
use Modules\Rota\Support\RosterAccess;

class RosterController
{
    public function index(Request $request): View|RedirectResponse
    {
        abort_unless($request->user()->can(RotaPermissions::MANAGE), 403);

        $rosters = RosterAccess::manageableRosters($request->user());

        if ($rosters->count() === 1) {
            return redirect()->route('rota.rosters.show', $rosters->first());
        }

        return view('rota::rota.rosters.index', [
            'rosters' => $rosters,
        ]);
    }

    public function show(Request $request, Roster $roster, DirectoryOrganisationScope $directoryScope): View
    {
        abort_unless(RosterAccess::canManage($request->user(), $roster), 403);

        $roster->load(['organisationUnit', 'activeMembers.user', 'members' => fn ($q) => $q->whereNotNull('removed_at')->with(['user', 'removedBy'])->orderByDesc('removed_at')->limit(20)]);

        $activeUserIds = $roster->activeMembers->pluck('user_id')->all();

        $candidateQuery = User::query()->active()->whereNotIn('id', $activeUserIds)->orderBy('name');
        $candidates = $directoryScope->apply($candidateQuery, $request->user())->limit(40)->get();

        return view('rota::rota.rosters.show', [
            'roster' => $roster,
            'candidates' => $candidates,
        ]);
    }

    public function storeMember(Request $request, Roster $roster, RosterMembers $rosterMembers): RedirectResponse
    {
        abort_unless(RosterAccess::canManage($request->user(), $roster), 403);

        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
        ]);

        $member = User::query()->active()->findOrFail($data['user_id']);

        try {
            $rosterMembers->add($roster, $member, $request->user(), autoAdded: false);
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['user_id' => $exception->getMessage()]);
        }

        return back()->with('status', $member->name.' added to the roster.');
    }

    public function destroyMember(Request $request, Roster $roster, RosterMember $member, RosterMembers $rosterMembers): RedirectResponse
    {
        abort_unless(RosterAccess::canManage($request->user(), $roster), 403);
        abort_unless((int) $member->rota_roster_id === (int) $roster->getKey(), 404);
        $member->loadMissing('user');

        $request->validate([
            'confirm' => ['required', 'accepted'],
        ]);

        $name = $member->user->name;
        $rosterMembers->remove($roster, $member, $request->user());

        return back()->with('status', $name.' removed from the roster. Removal is kept on record.');
    }
}
