<?php

namespace App\Models;

use App\Enums\VerificationRequestStatus;
use Database\Factories\MerchantVerificationRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * One submission of verification documents (commercial register and identity), reviewed by an admin.
 * Documents are stored on the private disk and are only served to admins.
 */
class MerchantVerificationRequest extends Model
{
    /** @use HasFactory<MerchantVerificationRequestFactory> */
    use HasFactory;

    public const COMMERCIAL_REGISTER = 'commercial_register';

    public const IDENTITY = 'identity';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending_review',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VerificationRequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<MerchantProfile, $this>
     */
    public function merchantProfile(): BelongsTo
    {
        return $this->belongsTo(MerchantProfile::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function reviewedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by_admin_id');
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('collection')->orderBy('sort_order');
    }

    public function isPendingReview(): bool
    {
        return $this->status === VerificationRequestStatus::PendingReview;
    }
}
