<?php

namespace App\Models;

use App\Enums\TopUpStatus;
use Database\Factories\TopUpRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A manual ShamCash top-up: the merchant pays outside the app and uploads the proof,
 * then an admin approves it and enters the points to credit (decision v1.2: no fixed rate).
 */
#[Fillable(['amount_paid', 'payment_reference', 'notes'])]
class TopUpRequest extends Model
{
    /** @use HasFactory<TopUpRequestFactory> */
    use HasFactory;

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
            'status' => TopUpStatus::class,
            'amount_paid' => 'decimal:2',
            'points_credited' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (TopUpRequest $topUpRequest): void {
            $topUpRequest->reference_no = sprintf('TOP-%06d', $topUpRequest->id);
            $topUpRequest->saveQuietly();
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merchant_id');
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function reviewedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by_admin_id');
    }

    /**
     * @return BelongsTo<WalletTransaction, $this>
     */
    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }

    /**
     * Payment proof files, stored on the private disk.
     *
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function isPendingReview(): bool
    {
        return $this->status === TopUpStatus::PendingReview;
    }
}
