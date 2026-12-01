<?php

namespace App\Core\Organisation\Http\Controllers;

use App\Core\Organisation\Exceptions\InvalidOrganisationUnitException;
use App\Core\Organisation\OrganisationUnit;
use App\Core\Organisation\OrganisationUnits;
use App\Core\Organisation\OrganisationUnitType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganisationIndexController
{
    public function index(Request $request): View
    {
        $type = OrganisationUnitType::tryFrom((string) $request->query('type', OrganisationUnitType::Division->value))
            ?? OrganisationUnitType::Division;

        $units = OrganisationUnit::query()
            ->ofType($type)
            ->with(['parent', 'usualSite', 'openMemberships'])
            ->orderBy('name')
            ->get();

        $parentOptions = $this->parentOptionsFor($type);
        $siteOptions = OrganisationUnit::query()
            ->ofType(OrganisationUnitType::Site)
            ->orderBy('name')
            ->get();

        return view('core.admin.organisation.index', [
            'type' => $type,
            'types' => OrganisationUnitType::cases(),
            'units' => $units,
            'parentOptions' => $parentOptions,
            'siteOptions' => $siteOptions,
            'counts' => collect(OrganisationUnitType::cases())
                ->mapWithKeys(fn (OrganisationUnitType $case) => [
                    $case->value => OrganisationUnit::query()->ofType($case)->count(),
                ]),
        ]);
    }

    public function store(Request $request, OrganisationUnits $units): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(OrganisationUnitType::class)],
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:organisation_units,id'],
            'usual_site_id' => ['nullable', 'integer', 'exists:organisation_units,id'],
            'default_rota_label' => ['nullable', 'string', 'max:120'],
            'is_default_for_new_members' => ['sometimes', 'boolean'],
            'active' => ['sometimes', 'boolean'],
        ]);

        try {
            $unit = $units->create([
                'type' => OrganisationUnitType::from($data['type']),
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

        return redirect()
            ->route('admin.organisation.index', ['type' => $unit->type])
            ->with('status', $unit->unitType()->label().' added.');
    }

    /**
     * @return Collection<int, OrganisationUnit>
     */
    private function parentOptionsFor(OrganisationUnitType $type)
    {
        $required = $type->requiredParentType();

        if ($required === null) {
            return OrganisationUnit::query()->whereRaw('1 = 0')->get();
        }

        return OrganisationUnit::query()->ofType($required)->orderBy('name')->get();
    }
}
