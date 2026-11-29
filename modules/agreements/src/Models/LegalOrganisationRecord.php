<?php

namespace Modules\Agreements\Models;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $kind
 * @property string $title
 * @property string|null $counterparty
 * @property int $owner_id
 * @property Carbon|null $starts_on
 * @property Carbon|null $ends_on
 * @property Carbon|null $expiry_reminded_at
 * @property string|null $notes
 */
class LegalOrganisationRecord extends Model
{
    public const KIND_CONTRACT = 'contract';

    public const KIND_MOU = 'mou';

    public const KIND_DATA_SHARING = 'data_sharing';

    /**
     * @var list<string>
     */
    public const KINDS = [
        self::KIND_CONTRACT,
        self::KIND_MOU,
        self::KIND_DATA_SHARING,
    ];

    protected $fillable = [
        'kind',
        'title',
        'counterparty',
        'owner_id',
        'starts_on',
        'ends_on',
        'expiry_reminded_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'expiry_reminded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
