<?php

namespace Modules\Rota\Models;

use App\Core\Access\Contracts\BelongsToTeam;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Operations\Models\Site;

/**
 * @property int $id
 * @property int $site_id
 * @property CarbonImmutable $week_start
 * @property string $status
 * @property Carbon|null $published_at
 * @property int|null $published_by
 * @property int|null $created_by
 * @property Carbon|null $archived_at
 * @property int|null $archived_by
 * @property string|null $status_before_archive
 * @property string|null $live_site_week_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Site|null $site
 */
class RotaWeek extends Model implements BelongsToTeam
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    protected $table = 'operations_rota_weeks';

    protected $fillable = [
        'site_id',
        'week_start',
        'status',
        'published_at',
        'published_by',
        'created_by',
        'archived_at',
        'archived_by',
        'status_before_archive',
    ];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return HasMany<Shift, $this>
     */
    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class)->orderBy('starts_at');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null || $this->status === self::STATUS_ARCHIVED;
    }

    public function canRestore(?int $withinDays = null): bool
    {
        if (! $this->isArchived() || $this->archived_at === null) {
            return false;
        }

        $days = $withinDays ?? max(1, (int) (config('intranet.retention.rota.restore_days') ?: 14));

        return $this->archived_at->greaterThanOrEqualTo(now()->subDays($days));
    }

    public function isSupervisedBy(User $user): bool
    {
        return $this->site?->isSupervisedBy($user) ?? false;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithArchived(Builder $query): Builder
    {
        return $query->withoutGlobalScope('live');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'week_start' => 'immutable_date',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('live', function (Builder $query) {
            $query->whereNull('archived_at');
        });

        static::saving(function (RotaWeek $week) {
            $week->live_site_week_key = $week->archived_at === null
                ? $week->site_id.'|'.$week->week_start->toDateString()
                : null;
        });
    }
}
