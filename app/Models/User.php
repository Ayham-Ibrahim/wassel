<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'account_type',
    'name',
    'phone',
    'phone_verified_at',
    'status',
    'suspended_at',
    'suspension_reason',
    'avatar_path',
    'terms_accepted_at',
    'last_login_at',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'account_type' => AccountType::class,
            'status' => UserStatus::class,
            'phone_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @return HasOne<MerchantProfile, $this>
     */
    public function merchantProfile(): HasOne
    {
        return $this->hasOne(MerchantProfile::class);
    }

    /**
     * Requests published by the user when acting as a customer.
     *
     * @return HasMany<ServiceRequest, $this>
     */
    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'customer_id');
    }

    /**
     * @return HasMany<DeviceToken, $this>
     */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    /**
     * @return HasOne<MerchantWallet, $this>
     */
    public function wallet(): HasOne
    {
        return $this->hasOne(MerchantWallet::class);
    }

    /**
     * Offers submitted by this merchant.
     *
     * @return HasMany<Offer, $this>
     */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class, 'merchant_id');
    }

    /**
     * @return HasMany<TopUpRequest, $this>
     */
    public function topUpRequests(): HasMany
    {
        return $this->hasMany(TopUpRequest::class, 'merchant_id');
    }

    public function isCustomer(): bool
    {
        return $this->account_type === AccountType::Customer;
    }

    public function isMerchant(): bool
    {
        return $this->account_type === AccountType::Merchant;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    #[Scope]
    protected function customers(Builder $query): void
    {
        $query->where('account_type', AccountType::Customer);
    }

    #[Scope]
    protected function merchants(Builder $query): void
    {
        $query->where('account_type', AccountType::Merchant);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', UserStatus::Active);
    }
}
