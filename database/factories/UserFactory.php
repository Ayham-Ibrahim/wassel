<?php

namespace Database\Factories;

use App\Enums\AccountType;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_type' => AccountType::Customer,
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('+9639########'),
            'phone_verified_at' => now(),
            'status' => UserStatus::Active,
            'terms_accepted_at' => now(),
        ];
    }

    public function customer(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_type' => AccountType::Customer,
        ]);
    }

    public function merchant(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_type' => AccountType::Merchant,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Suspended,
            'suspended_at' => now(),
            'suspension_reason' => fake()->sentence(),
        ]);
    }

    /**
     * Indicate that the user's phone number has not been verified yet.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'phone_verified_at' => null,
        ]);
    }
}
