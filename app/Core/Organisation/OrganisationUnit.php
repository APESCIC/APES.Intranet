<?php

namespace App\Core\Organisation;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrganisationUnit extends Model
{
    protected $fillable = [
        'type',
        'name',
        'parent_id',
        'usual_site_id',
        'default_rota_label',
        'is_default_for_new_members',
        'active',
    ];

    /**
     * @return BelongsTo<OrganisationUnit, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<OrganisationUnit, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return BelongsTo<OrganisationUnit, $this>
     */
    public function usualSite(): BelongsTo
    {
        return $this->belongsTo(self::class, 'usual_site_id');
    }

    /**
     * @return HasMany<OrganisationMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(OrganisationMembership::class);
    }

    /**
     * @return HasMany<OrganisationMembership, $this>
     */
    public function openMemberships(): HasMany
    {
        return $this->memberships()->whereNull('ended_at');
    }

    public function unitType(): OrganisationUnitType
    {
        return OrganisationUnitType::from($this->type);
    }

    /**
     * @param  Builder<OrganisationUnit>  $query
     * @return Builder<OrganisationUnit>
     */
    public function scopeOfType(Builder $query, OrganisationUnitType $type): Builder
    {
        return $query->where('type', $type->value);
    }

    /**
     * @param  Builder<OrganisationUnit>  $query
     * @return Builder<OrganisationUnit>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    /**
     * @return list<OrganisationUnit>
     */
    public function ancestry(): array
    {
        $chain = [];
        $current = $this;

        while ($current !== null) {
            array_unshift($chain, $current);
            $current = $current->parent;
        }

        return $chain;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default_for_new_members' => 'boolean',
            'active' => 'boolean',
        ];
    }
}
