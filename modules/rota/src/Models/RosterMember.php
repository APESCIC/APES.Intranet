<?php

namespace Modules\Rota\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $rota_roster_id
 * @property int $user_id
 * @property Carbon $added_at
 * @property Carbon|null $removed_at
 * @property int|null $added_by
 * @property int|null $removed_by
 * @property bool $auto_added
 * @property bool $never_auto_add_again
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class RosterMember extends Model
{
    protected $table = 'rota_roster_members';

    protected $fillable = [
        'rota_roster_id',
        'user_id',
        'added_at',
        'removed_at',
        'added_by',
        'removed_by',
        'auto_added',
        'never_auto_add_again',
    ];

    /**
     * @return BelongsTo<Roster, $this>
     */
    public function roster(): BelongsTo
    {
        return $this->belongsTo(Roster::class, 'rota_roster_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function removedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'removed_by');
    }

    public function isActive(): bool
    {
        return $this->removed_at === null;
    }

    /**
     * @param  Builder<RosterMember>  $query
     * @return Builder<RosterMember>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('removed_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'added_at' => 'datetime',
            'removed_at' => 'datetime',
            'auto_added' => 'boolean',
            'never_auto_add_again' => 'boolean',
        ];
    }
}
