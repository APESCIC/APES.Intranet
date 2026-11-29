<?php

namespace Modules\Agreements\Models;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $status
 * @property string $title
 * @property int|null $template_version_id
 * @property Carbon|null $starts_on
 * @property Carbon|null $ends_on
 * @property Carbon|null $expiry_reminded_at
 * @property Carbon|null $signed_at
 * @property string|null $signed_pdf_path
 * @property string|null $audit_evidence_path
 * @property string|null $signature_path
 * @property string|null $content_hash
 * @property string|null $version_label
 * @property string|null $signed_ip
 * @property string|null $signed_user_agent
 */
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
        'expiry_reminded_at',
        'signed_at',
        'signed_pdf_path',
        'audit_evidence_path',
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
            'expiry_reminded_at' => 'datetime',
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

    /**
     * @return BelongsTo<AgreementTemplateVersion, $this>
     */
    public function templateVersion(): BelongsTo
    {
        return $this->belongsTo(AgreementTemplateVersion::class, 'template_version_id');
    }

    public function hasStoredPdf(): bool
    {
        return is_string($this->signed_pdf_path) && $this->signed_pdf_path !== '';
    }

    public function hasAuditEvidence(): bool
    {
        return is_string($this->audit_evidence_path) && $this->audit_evidence_path !== '';
    }

    public function isExpired(): bool
    {
        if ($this->status === self::STATUS_EXPIRED) {
            return true;
        }

        return $this->ends_on !== null && $this->ends_on->isPast();
    }
}
