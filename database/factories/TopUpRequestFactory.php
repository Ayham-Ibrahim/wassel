<?php

namespace Database\Factories;

use App\Enums\TopUpStatus;
use App\Models\TopUpRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TopUpRequest>
 */
class TopUpRequestFactory extends Factory
{
    /**
     * Define the model's default state (awaiting admin review).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_id' => User::factory()->merchant(),
            'amount_paid' => fake()->numberBetween(10, 500) * 1000,
            'payment_reference' => fake()->bothify('SC-########'),
            'notes' => null,
            'status' => TopUpStatus::PendingReview,
        ];
    }

    public function forMerchant(User $merchant): static
    {
        return $this->state(fn (array $attributes) => [
            'merchant_id' => $merchant->id,
        ]);
    }
}
