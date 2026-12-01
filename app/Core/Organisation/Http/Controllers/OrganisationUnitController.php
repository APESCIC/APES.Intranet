<?php

namespace App\Core\Organisation\Http\Controllers;

use App\Core\Organisation\Exceptions\InvalidOrganisationUnitException;
use App\Core\Organisation\OrganisationMembership;
use App\Core\Organisation\OrganisationUnit;
use App\Core\Organisation\OrganisationUnits;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganisationUnitController
{
    public function show(OrganisationUnit $organisationUnit): View
    {
        $organisationUnit->load(['parent', 'usualSite', 'openMemberships.user']);

        $parentOptions = $organisationUnit->unitType()->requiredParentType() !== null
            ? OrganisationUnit::query()
                ->ofType($organisationUnit->unitType()->requiredParentType())
                ->orderBy('name')
                ->get()
            : collect();

        $siteOptions = OrganisationUnit::query()
            ->ofType(OrganisationUnitType::Site)
            ->orderBy('name')
            ->get();

        $memberCandidates = User::query()
            ->directoryVisible()
            ->orderBy('name')
            ->limit(200)
            ->get(['id', 'name', 'email']);

        $primaryByUser = OrganisationMembership::query()
            ->open()
            ->where('is_primary', true)
            ->whereIn('user_id', $organisationUnit->openMemberships->pluck('user_id'))
            ->with('unit')
            ->get()
            ->keyBy('user_id');

        return view('core.admin.organisation.show', [
            'unit' => $organisationUnit,
            'parentOptions' => $parentOptions,
            'siteOptions' => $siteOptions,
            'memberCandidates' => $memberCandidates,
            'primaryByUser' => $primaryByUser,
        ]);
    }

    public function update(Request $request, OrganisationUnit $organisationUnit, OrganisationUnits $units): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:organisation_units,id'],
            'usual_site_id' => ['nullable', 'integer', 'exists:organisation_units,id'],
            'default_rota_label' => ['nullable', 'string', 'max:120'],
            'is_default_for_new_members' => ['sometimes', 'boolean'],
            'active' => ['sometimes', 'boolean'],
        ]);

        try {
            $units->update($organisationUnit, [
                'name' => $data['name'],
                'parent_id' => $data['parent_id'] ?? null,
                'usual_site_id' => $data['usual_site_id'] ?? null,
                'default_rota_label' => $data['default_rota_label'] ?? null,
                'is_default_for_new_members' => $request->boolean('is_default_for_new_members'),
                'active' => $request->boolean('active', true),
            ]);
        } catch (InvalidOrganisationUnitException $exception) {
            return back()->withInput()->withErrors(['name' => $exception->getMessage()]);
        }

        return back()->with('status', 'Saved.');
    }
}
