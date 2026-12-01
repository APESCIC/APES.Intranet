<?php

namespace App\Core\Organisation;

use App\Core\Audit\AuditLogger;
use App\Core\Organisation\Exceptions\InvalidOrganisationUnitException;
use Illuminate\Support\Facades\DB;

final class OrganisationUnits
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{
     *     type: OrganisationUnitType|string,
     *     name: string,
     *     parent_id?: int|null,
     *     usual_site_id?: int|null,
     *     default_rota_label?: string|null,
     *     is_default_for_new_members?: bool,
     *     active?: bool
     * }  $attributes
     */
    public function create(array $attributes): OrganisationUnit
    {
        $type = $attributes['type'] instanceof OrganisationUnitType
            ? $attributes['type']
            : OrganisationUnitType::from((string) $attributes['type']);

        $parent = isset($attributes['parent_id']) && $attributes['parent_id'] !== null
            ? OrganisationUnit::query()->find($attributes['parent_id'])
            : null;

        $this->assertValidParent($type, $parent);

        $usualSite = isset($attributes['usual_site_id']) && $attributes['usual_site_id'] !== null
            ? OrganisationUnit::query()->find($attributes['usual_site_id'])
            : null;

        if ($usualSite !== null && $usualSite->unitType() !== OrganisationUnitType::Site) {
            throw new InvalidOrganisationUnitException('Usual site must be an organisation site.');
        }

        if ($type !== OrganisationUnitType::Team && ($attributes['usual_site_id'] ?? null) !== null) {
            throw new InvalidOrganisationUnitException('Only teams may have a usual site.');
        }

        if ($type !== OrganisationUnitType::Team && ($attributes['default_rota_label'] ?? null) !== null) {
            throw new InvalidOrganisationUnitException('Only teams may have a default rota label.');
        }

        if ($type !== OrganisationUnitType::Team && ($attributes['is_default_for_new_members'] ?? false)) {
            throw new InvalidOrganisationUnitException('Only a team may be the default for new members.');
        }

        return DB::transaction(function () use ($attributes, $type, $parent, $usualSite): OrganisationUnit {
            if (($attributes['is_default_for_new_members'] ?? false) === true) {
                OrganisationUnit::query()
                    ->where('is_default_for_new_members', true)
                    ->update(['is_default_for_new_members' => false]);
            }

            $unit = OrganisationUnit::query()->create([
                'type' => $type->value,
                'name' => trim((string) $attributes['name']),
                'parent_id' => $parent?->getKey(),
                'usual_site_id' => $usualSite?->getKey(),
                'default_rota_label' => $attributes['default_rota_label'] ?? null,
                'is_default_for_new_members' => (bool) ($attributes['is_default_for_new_members'] ?? false),
                'active' => (bool) ($attributes['active'] ?? true),
            ]);

            $this->audit->record('organisation.unit_created', $unit, [
                'type' => $unit->type,
                'name' => $unit->name,
                'parent_id' => $unit->parent_id,
            ]);

            return $unit;
        });
    }

    public function assertValidParent(OrganisationUnitType $type, ?OrganisationUnit $parent): void
    {
        $required = $type->requiredParentType();

        if ($required === null) {
            if ($parent !== null) {
                throw new InvalidOrganisationUnitException(
                    $type->label().' units must not have a parent.'
                );
            }

            return;
        }

        if ($parent === null) {
            throw new InvalidOrganisationUnitException(
                $type->label().' units need a '.$required->label().' parent.'
            );
        }

        if ($parent->unitType() !== $required) {
            throw new InvalidOrganisationUnitException(
                $type->label().' units must hang under a '.$required->label().'.'
            );
        }
    }

    public function defaultTeamForNewMembers(): ?OrganisationUnit
    {
        return OrganisationUnit::query()
            ->ofType(OrganisationUnitType::Team)
            ->active()
            ->where('is_default_for_new_members', true)
            ->first();
    }
}
