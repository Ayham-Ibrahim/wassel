<?php

namespace App\Services\Wallet;

use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Admin;
use App\Models\MerchantWallet;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only way merchant points move. Each movement locks the wallet row, updates the balance
 * and writes an immutable ledger row with the balance before and after, in one transaction.
 *
 * An idempotency key makes a movement happen at most once: repeating the call returns
 * the original transaction instead of moving the points again.
 */
class WalletService
{
    public function walletFor(User $merchant): MerchantWallet
    {
        return MerchantWallet::firstOrCreate(['user_id' => $merchant->id]);
    }

    public function credit(User $merchant, int $points, WalletTransactionType $type, ?Model $source = null, ?Admin $admin = null, ?string $description = null, ?string $idempotencyKey = null): WalletTransaction
    {
        if (! $type->isCredit()) {
            throw new InvalidArgumentException("{$type->value} is not a credit transaction type.");
        }

        return $this->move($merchant, $points, $type, $source, $admin, $description, $idempotencyKey);
    }

    /**
     * @throws InsufficientBalanceException
     */
    public function debit(User $merchant, int $points, WalletTransactionType $type, ?Model $source = null, ?Admin $admin = null, ?string $description = null, ?string $idempotencyKey = null): WalletTransaction
    {
        if ($type->isCredit()) {
            throw new InvalidArgumentException("{$type->value} is not a debit transaction type.");
        }

        return $this->move($merchant, -$points, $type, $source, $admin, $description, $idempotencyKey);
    }

    private function move(User $merchant, int $signedPoints, WalletTransactionType $type, ?Model $source, ?Admin $admin, ?string $description, ?string $idempotencyKey): WalletTransaction
    {
        if ($signedPoints === 0) {
            throw new InvalidArgumentException('A wallet transaction must move at least one point.');
        }

        $this->walletFor($merchant);

        return DB::transaction(function () use ($merchant, $signedPoints, $type, $source, $admin, $description, $idempotencyKey): WalletTransaction {
            $wallet = MerchantWallet::where('user_id', $merchant->id)->lockForUpdate()->firstOrFail();

            if ($idempotencyKey !== null && $existing = WalletTransaction::firstWhere('idempotency_key', $idempotencyKey)) {
                return $existing;
            }

            $balanceAfter = $wallet->balance + $signedPoints;

            if ($balanceAfter < 0) {
                throw new InsufficientBalanceException($wallet->balance, -$signedPoints);
            }

            $transaction = $wallet->transactions()->create([
                'type' => $type,
                'amount' => $signedPoints,
                'balance_before' => $wallet->balance,
                'balance_after' => $balanceAfter,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'admin_id' => $admin?->id,
                'description' => $description,
                'idempotency_key' => $idempotencyKey,
            ]);

            $wallet->forceFill(['balance' => $balanceAfter])->save();

            return $transaction;
        });
    }
}
