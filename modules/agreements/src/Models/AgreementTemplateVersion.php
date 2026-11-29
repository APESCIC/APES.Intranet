<?php

namespace Modules\Agreements\Models;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $agreement_template_id
 * @property int $version_number
 * @property string $version_label
 * @property string $body_html
 * @property string|null $change_note
 * @property int|null $created_by_id
 * @property Carbon $published_at
 */
class AgreementTemplateVersion extends Model
{
    protected $fillable = [
        'agreement_template_id',
        'version_number',
        'version_label',
        'body_html',
        'change_note',
        'created_by_id',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AgreementTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(AgreementTemplate::class, 'agreement_template_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * @return HasMany<Agreement, $this>
     */
    public function agreements(): HasMany
    {
        return $this->hasMany(Agreement::class, 'template_version_id');
    }
}
