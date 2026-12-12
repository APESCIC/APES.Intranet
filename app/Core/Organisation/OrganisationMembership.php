<?php

namespace App\Core\Organisation;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganisationMembership extends Model
{
    protected $fillable = [
        'user_id',
        'organisation_unit_id',
        'is_primary',
        'ended_at',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<OrganisationUnit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(OrganisationUnit::class, 'organisation_unit_id');
    }

    public function isOpen(): bool
    {
        return $this->ended_at === null;
    }

    /**
     * @param  Builder<OrganisationMembership>  $query
     * @return Builder<OrganisationMembership>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('ended_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'ended_at' => 'datetime',
        ];
    }
}
