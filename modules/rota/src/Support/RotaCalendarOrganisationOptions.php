<?php

namespace Modules\Rota\Support;

use App\Core\Organisation\OrganisationUnit;
use App\Core\Organisation\OrganisationUnitType;
use Illuminate\Support\Collection;

/**
 * Active organisation units for the rota filter bar.
 */
final class RotaCalendarOrganisationOptions
{
    /**
     * @return array{
     *     divisions: Collection<int, OrganisationUnit>,
     *     departments: Collection<int, OrganisationUnit>,
     *     teams: Collection<int, OrganisationUnit>,
     *     sites: Collection<int, OrganisationUnit>,
     *     internal_locations: Collection<int, OrganisationUnit>
     * }
     */
    public static function all(): array
    {
        return [
            'divisions' => OrganisationUnit::query()->ofType(OrganisationUnitType::Division)->active()->orderBy('name')->get(),
            'departments' => OrganisationUnit::query()->ofType(OrganisationUnitType::Department)->active()->orderBy('name')->get(),
            'teams' => OrganisationUnit::query()->ofType(OrganisationUnitType::Team)->active()->orderBy('name')->get(),
            'sites' => OrganisationUnit::query()->ofType(OrganisationUnitType::Site)->active()->orderBy('name')->get(),
            'internal_locations' => OrganisationUnit::query()->ofType(OrganisationUnitType::InternalLocation)->active()->orderBy('name')->get(),
        ];
    }
}
