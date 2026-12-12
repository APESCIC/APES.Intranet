<?php

namespace App\Core\Organisation\Http\Controllers;

use App\Core\Organisation\Exceptions\InvalidOrganisationUnitException;
use App\Core\Organisation\OrganisationMembership;
use App\Core\Organisation\OrganisationMemberships;
use App\Core\Organisation\OrganisationUnit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrganisationMembershipController
{
    public function store(
        Request $request,
        OrganisationUnit $organisationUnit,
        OrganisationMemberships $memberships,
    ): RedirectResponse {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);

        $user = User::query()->findOrFail($data['user_id']);

        try {
            $memberships->add($user, $organisationUnit, primary: $request->boolean('is_primary'));
        } catch (InvalidOrganisationUnitException $exception) {
            return back()->withErrors(['user_id' => $exception->getMessage()]);
        }

        return back()->with('status', 'Member added.');
    }

    public function makePrimary(
        OrganisationMembership $organisationMembership,
        OrganisationMemberships $memberships,
    ): RedirectResponse {
        try {
            $memberships->makePrimary($organisationMembership);
        } catch (InvalidOrganisationUnitException $exception) {
            return back()->withErrors(['membership' => $exception->getMessage()]);
        }

        return back()->with('status', 'Primary team updated.');
    }

    public function destroy(
        OrganisationMembership $organisationMembership,
        OrganisationMemberships $memberships,
    ): RedirectResponse {
        $memberships->end($organisationMembership);

        return back()->with('status', 'Member removed.');
    }
}
