<?php

namespace Modules\Agreements\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $member_type
 * @property string $title
 */
class AgreementTemplate extends Model
{
    /**
     * @var list<string>
     */
    public const MEMBER_TYPES = [
        'staff',
        'volunteer',
        'student',
    ];

    protected $fillable = [
        'member_type',
        'title',
    ];

    /**
     * @return HasMany<AgreementTemplateVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(AgreementTemplateVersion::class)->orderByDesc('version_number');
    }

    /**
     * @return HasOne<AgreementTemplateVersion, $this>
     */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(AgreementTemplateVersion::class)->latestOfMany('version_number');
    }
}
