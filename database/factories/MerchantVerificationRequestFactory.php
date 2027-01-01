<?php

namespace Database\Factories;

use App\Enums\VerificationRequestStatus;
use App\Models\MerchantProfile;
use App\Models\MerchantVerificationRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MerchantVerificationRequest>
 */
class MerchantVerificationRequestFactory extends Factory
{
    /**
     * Define the model's default state (awaiting admin review).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_profile_id' => MerchantProfile::factory(),
            'status' => VerificationRequestStatus::PendingReview,
        ];
    }
}
