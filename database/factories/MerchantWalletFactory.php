<?php

namespace Database\Factories;

use App\Models\MerchantWallet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MerchantWallet>
 */
class MerchantWalletFactory extends Factory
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
            'balance' => 0,
        ];
    }

    public function withBalance(int $points): static
    {
        return $this->state(fn (array $attributes) => [
            'balance' => $points,
        ]);
    }
}
