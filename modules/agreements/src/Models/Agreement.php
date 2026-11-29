<?php

namespace Modules\Agreements\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Agreement extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending_signature';

    public const STATUS_SIGNED = 'signed';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_WITHDRAWN = 'withdrawn';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING,
        self::STATUS_SIGNED,
        self::STATUS_EXPIRED,
        self::STATUS_WITHDRAWN,
    ];

    protected $fillable = [
        'user_id',
        'type',
        'status',
        'title',
        'template_version_id',
        'starts_on',
        'ends_on',
        'signed_at',
        'signed_pdf_path',
        'signature_path',
        'content_hash',
        'version_label',
        'signed_ip',
        'signed_user_agent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'signed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasStoredPdf(): bool
    {
        return is_string($this->signed_pdf_path) && $this->signed_pdf_path !== '';
    }

    public function isExpired(): bool
    {
        if ($this->status === self::STATUS_EXPIRED) {
            return true;
        }

        return $this->ends_on !== null && $this->ends_on->isPast();
    }
}
