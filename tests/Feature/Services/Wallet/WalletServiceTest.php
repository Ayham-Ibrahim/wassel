<?php

use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientBalanceException;
use App\Models\MerchantWallet;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Wallet\WalletService;

it('credits and debits the balance and records each movement in the ledger', function () {
    $merchant = User::factory()->merchant()->create();
    $wallets = app(WalletService::class);

    $wallets->credit($merchant, 100, WalletTransactionType::TopUp);
    $debit = $wallets->debit($merchant, 30, WalletTransactionType::OfferFee);

    expect($wallets->walletFor($merchant)->balance)->toBe(70)
        ->and($debit->only(['amount', 'balance_before', 'balance_after']))->toBe(['amount' => -30, 'balance_before' => 100, 'balance_after' => 70])
        ->and(WalletTransaction::count())->toBe(2);
});

it('refuses a debit that would make the balance negative', function () {
    $merchant = User::factory()->merchant()->create();
    MerchantWallet::factory()->for($merchant)->withBalance(5)->create();

    expect(fn () => app(WalletService::class)->debit($merchant, 6, WalletTransactionType::OfferFee))
        ->toThrow(InsufficientBalanceException::class);

    expect($merchant->wallet->refresh()->balance)->toBe(5)
        ->and(WalletTransaction::count())->toBe(0);
});

it('applies a movement only once per idempotency key', function () {
    $merchant = User::factory()->merchant()->create();
    $wallets = app(WalletService::class);

    $first = $wallets->credit($merchant, 50, WalletTransactionType::TopUp, idempotencyKey: 'top_up:1');
    $second = $wallets->credit($merchant, 50, WalletTransactionType::TopUp, idempotencyKey: 'top_up:1');

    expect($second->id)->toBe($first->id)
        ->and($wallets->walletFor($merchant)->balance)->toBe(50);
});

it('rejects a transaction type that moves in the wrong direction', function () {
    $merchant = User::factory()->merchant()->create();

    expect(fn () => app(WalletService::class)->credit($merchant, 10, WalletTransactionType::OfferFee))
        ->toThrow(InvalidArgumentException::class);
});

it('keeps ledger rows immutable', function () {
    $transaction = WalletTransaction::factory()->create();

    expect(fn () => $transaction->update(['amount' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $transaction->delete())->toThrow(LogicException::class);
});
