<?php

namespace App\Models;

use App\Enums\OfferStatus;
use Database\Factories\OfferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A merchant's offer on a service request, tied to the request's offers cycle.
 * Status, cycle and fee columns are set by OfferService only.
 */
#[Fillable(['amount', 'execution_days', 'description', 'terms'])]
class Offer extends Model
{
    /** @use HasFactory<OfferFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'fee_points' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OfferStatus::class,
            'amount' => 'decimal:2',
            'execution_days' => 'integer',
            'cycle' => 'integer',
            'fee_points' => 'integer',
            'withdrawn_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ServiceRequest, $this>
     */
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merchant_id');
    }

    /**
     * @return BelongsTo<WalletTransaction, $this>
     */
    public function feeTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'fee_transaction_id');
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('sort_order');
    }

    /**
     * Offers the customer can still see and compare: not withdrawn.
     */
    #[Scope]
    protected function visibleToCustomer(Builder $query): void
    {
        $query->where('status', '!=', OfferStatus::Withdrawn);
    }

    /**
     * Offers of the request's current cycle, the only ones that can still be selected.
     */
    #[Scope]
    protected function inCurrentCycle(Builder $query): void
    {
        $query->whereHas('serviceRequest', fn (Builder $serviceRequest) => $serviceRequest->whereColumn('service_requests.cycle', 'offers.cycle'));
    }

    public function isPending(): bool
    {
        return $this->status === OfferStatus::Pending;
    }
}
