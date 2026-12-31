<?php

namespace App\Models;

use App\Models\Concerns\HasActiveAndOrderedScopes;
use Database\Factories\AreaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['city_id', 'name', 'sort_order', 'is_active'])]
class Area extends Model
{
    /** @use HasFactory<AreaFactory> */
    use HasActiveAndOrderedScopes, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * @return HasMany<ServiceRequest, $this>
     */
    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    /**
     * @return HasMany<MerchantProfile, $this>
     */
    public function merchantProfiles(): HasMany
    {
        return $this->hasMany(MerchantProfile::class);
    }

    public function isInUse(): bool
    {
        return $this->merchantProfiles()->exists() || $this->serviceRequests()->withTrashed()->exists();
    }
}
