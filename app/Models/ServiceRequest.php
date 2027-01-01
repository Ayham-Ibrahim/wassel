<?php

namespace App\Models;

use App\Enums\ServiceRequestStatus;
use Database\Factories\ServiceRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A customer's request (named ServiceRequest to avoid clashing with Illuminate\Http\Request).
 *
 * Status, cycle, counters and moderation columns are intentionally not mass assignable:
 * they change only through server-side workflows.
 */
#[Fillable([
    'customer_id',
    'main_category_id',
    'category_id',
    'service_type_id',
    'city_id',
    'area_id',
    'address_details',
    'latitude',
    'longitude',
    'title',
    'description',
    'is_urgent',
    'offer_duration_hours',
])]
class ServiceRequest extends Model
{
    /** @use HasFactory<ServiceRequestFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'cycle' => 1,
        'offers_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ServiceRequestStatus::class,
            'is_urgent' => 'boolean',
            'is_hidden' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'offer_duration_hours' => 'integer',
            'cycle' => 'integer',
            'offers_count' => 'integer',
            'published_at' => 'datetime',
            'offers_deadline_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Assign a human-readable reference number once the primary key is known.
     */
    protected static function booted(): void
    {
        static::created(function (ServiceRequest $serviceRequest): void {
            $serviceRequest->reference_no = sprintf('REQ-%06d', $serviceRequest->id);
            $serviceRequest->saveQuietly();
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function mainCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'main_category_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<ServiceType, $this>
     */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function cancelledByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'cancelled_by_admin_id');
    }

    /**
     * @return HasMany<RequestAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(RequestAnswer::class);
    }

    /**
     * @return HasMany<RequestStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(RequestStatusHistory::class);
    }

    /**
     * @return HasMany<Offer, $this>
     */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Requests merchants can currently see and bid on.
     */
    #[Scope]
    protected function openForOffers(Builder $query): void
    {
        $query->whereIn('status', ServiceRequestStatus::acceptingOffers())
            ->where('is_hidden', false)
            ->where('offers_deadline_at', '>', now());
    }

    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_hidden', false);
    }
}
