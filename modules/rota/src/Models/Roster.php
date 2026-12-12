<?php

namespace Modules\Rota\Models;

use App\Core\Organisation\OrganisationUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Operations\Models\Site;

/**
 * @property int $id
 * @property int $organisation_unit_id
 * @property string|null $label
 * @property int|null $operations_site_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read OrganisationUnit|null $organisationUnit
 * @property-read Site|null $operationsSite
 */
class Roster extends Model
{
    protected $table = 'rota_rosters';

    protected $fillable = [
        'organisation_unit_id',
        'label',
        'operations_site_id',
    ];

    /**
     * @return BelongsTo<OrganisationUnit, $this>
     */
    public function organisationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganisationUnit::class, 'organisation_unit_id');
    }

    /**
     * @return BelongsTo<Site, $this>
     */
    public function operationsSite(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'operations_site_id');
    }

    /**
     * @return HasMany<RosterMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(RosterMember::class, 'rota_roster_id');
    }

    /**
     * @return HasMany<RosterMember, $this>
     */
    public function activeMembers(): HasMany
    {
        return $this->members()->whereNull('removed_at')->orderBy('added_at');
    }

    public function displayName(): string
    {
        if (filled($this->label)) {
            return $this->label;
        }

        $unit = $this->organisationUnit;

        return $unit !== null ? $unit->name : 'Roster';
    }
}
