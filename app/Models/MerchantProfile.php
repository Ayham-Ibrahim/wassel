<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Database\Factories\MerchantProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'user_id',
    'business_name',
    'owner_name',
    'business_type',
    'description',
    'city_id',
    'area_id',
    'address',
    'contact_phone',
    'whatsapp',
    'logo_path',
])]
class MerchantProfile extends Model
{
    /** @use HasFactory<MerchantProfileFactory> */
    use HasFactory;

    /**
     * Verification status and rating aggregates are not mass assignable:
     * they change only through dedicated admin and review workflows.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'verification_status' => 'not_verified',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verification_status' => VerificationStatus::class,
            'verified_at' => 'datetime',
            'rating_avg' => 'decimal:2',
            'ratings_count' => 'integer',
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
     * Categories the merchant works in, used to match incoming requests.
     *
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'merchant_category');
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * @return HasMany<MerchantVerificationRequest, $this>
     */
    public function verificationRequests(): HasMany
    {
        return $this->hasMany(MerchantVerificationRequest::class);
    }

    /**
     * @return HasOne<MerchantVerificationRequest, $this>
     */
    public function latestVerificationRequest(): HasOne
    {
        return $this->hasOne(MerchantVerificationRequest::class)->latestOfMany();
    }

    public function isVerified(): bool
    {
        return $this->verification_status === VerificationStatus::Verified;
    }
}
