<?php

namespace Database\Factories;

use App\Enums\OfferStatus;
use App\Models\MerchantProfile;
use App\Models\Offer;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Offer>
 */
class OfferFactory extends Factory
{
    /**
     * Define the model's default state (a pending offer from a merchant with a profile).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_request_id' => ServiceRequest::factory()->published(),
            'merchant_id' => fn () => MerchantProfile::factory()->create()->user_id,
            'cycle' => fn (array $attributes) => ServiceRequest::find($attributes['service_request_id'])->cycle,
            'amount' => fake()->numberBetween(50, 5000) * 1000,
            'execution_days' => fake()->numberBetween(1, 14),
            'description' => fake()->paragraph(),
            'terms' => null,
            'status' => OfferStatus::Pending,
            'fee_points' => 0,
        ];
    }

    public function forMerchant(User $merchant): static
    {
        return $this->state(fn (array $attributes) => [
            'merchant_id' => $merchant->id,
        ]);
    }

    public function withdrawn(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OfferStatus::Withdrawn,
            'withdrawn_at' => now(),
        ]);
    }
}
