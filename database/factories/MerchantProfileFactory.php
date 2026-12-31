<?php

namespace Database\Factories;

use App\Enums\VerificationStatus;
use App\Models\Area;
use App\Models\MerchantProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MerchantProfile>
 */
class MerchantProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->merchant(),
            'business_name' => fake()->company(),
            'owner_name' => fake()->name(),
            'business_type' => fake()->word(),
            'description' => fake()->paragraph(),
            'area_id' => Area::factory(),
            'city_id' => fn (array $attributes) => Area::find($attributes['area_id'])->city_id,
            'address' => fake()->streetAddress(),
            'contact_phone' => fake()->numerify('+9639########'),
        ];
    }

    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'verification_status' => VerificationStatus::Verified,
            'verified_at' => now(),
        ]);
    }
}
