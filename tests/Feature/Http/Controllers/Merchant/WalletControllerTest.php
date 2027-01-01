<?php

use App\Enums\WalletTransactionType;
use App\Models\TopUpRequest;
use App\Models\User;
use App\Services\Wallet\WalletService;

it('shows the balance and the number of pending top-ups', function () {
    $merchant = actingAsMerchant();
    app(WalletService::class)->credit($merchant, 40, WalletTransactionType::TopUp);
    TopUpRequest::factory()->forMerchant($merchant)->create();

    $this->getJson('/api/merchant/wallet')
        ->assertOk()
        ->assertJsonPath('data.balance', 40)
        ->assertJsonPath('data.pending_top_ups_count', 1);
});

it('creates an empty wallet on first access', function () {
    actingAsMerchant();

    $this->getJson('/api/merchant/wallet')->assertOk()->assertJsonPath('data.balance', 0);
});

it('lists only the merchant\'s own ledger, filtered by direction', function () {
    $merchant = actingAsMerchant();
    $wallets = app(WalletService::class);
    $wallets->credit($merchant, 40, WalletTransactionType::TopUp);
    $wallets->debit($merchant, 5, WalletTransactionType::OfferFee);
    $wallets->credit(User::factory()->merchant()->create(), 10, WalletTransactionType::TopUp);

    $this->getJson('/api/merchant/wallet/transactions?direction=debit')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.type', 'offer_fee')
        ->assertJsonPath('data.0.points', 5)
        ->assertJsonPath('data.0.balance_after', 35);
});
