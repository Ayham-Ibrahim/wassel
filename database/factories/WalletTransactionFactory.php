<?php

namespace Database\Factories;

use App\Enums\WalletTransactionType;
use App\Models\MerchantWallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WalletTransaction>
 */
class WalletTransactionFactory extends Factory
{
    /**
     * Define the model's default state (a top-up credit on an empty wallet).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $points = fake()->numberBetween(10, 500);

        return [
            'merchant_wallet_id' => MerchantWallet::factory(),
            'type' => WalletTransactionType::TopUp,
            'amount' => $points,
            'balance_before' => 0,
            'balance_after' => $points,
            'description' => 'شحن رصيد',
        ];
    }
}
