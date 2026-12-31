<?php

namespace App\Models;

use App\Models\Concerns\HasActiveAndOrderedScopes;
use Database\Factories\CityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'sort_order', 'is_active'])]
class City extends Model
{
    /** @use HasFactory<CityFactory> */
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
     * @return HasMany<Area, $this>
     */
    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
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
        return $this->areas()->exists()
            || $this->merchantProfiles()->exists()
            || $this->serviceRequests()->withTrashed()->exists();
    }
}
