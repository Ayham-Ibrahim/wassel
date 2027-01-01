<?php

use App\Enums\WalletTransactionType;
use App\Models\AdminAuditLog;
use App\Models\User;
use App\Services\Wallet\WalletService;

it('credits a merchant manually with a reason and an audit entry', function () {
    $admin = actingAsAdmin();
    $merchant = User::factory()->merchant()->create();

    $this->postJson("/api/admin/merchants/{$merchant->id}/wallet/adjustments", ['direction' => 'credit', 'points' => 30, 'reason' => 'تعويض'])
        ->assertCreated()
        ->assertJsonPath('data.type', 'admin_credit')
        ->assertJsonPath('data.balance_after', 30)
        ->assertJsonPath('data.admin.id', $admin->id);

    expect(AdminAuditLog::where('action', 'wallet.adjusted')->exists())->toBeTrue();
});

it('refuses a manual debit beyond the balance', function () {
    actingAsAdmin();
    $merchant = User::factory()->merchant()->create();

    $this->postJson("/api/admin/merchants/{$merchant->id}/wallet/adjustments", ['direction' => 'debit', 'points' => 1, 'reason' => 'خصم'])
        ->assertStatus(409)
        ->assertJsonPath('errors.code', 'insufficient_balance');
});

it('shows the balance with totals per transaction type', function () {
    actingAsAdmin();
    $merchant = User::factory()->merchant()->create();
    $wallets = app(WalletService::class);
    $wallets->credit($merchant, 50, WalletTransactionType::TopUp);
    $wallets->debit($merchant, 5, WalletTransactionType::OfferFee);
    $wallets->debit($merchant, 5, WalletTransactionType::OfferFee);

    $totals = $this->getJson("/api/admin/merchants/{$merchant->id}/wallet")
        ->assertOk()
        ->assertJsonPath('data.balance', 40)
        ->json('data.totals_by_type');

    expect(collect($totals)->keyBy('type')['offer_fee'])->toMatchArray(['total_points' => 10, 'transactions_count' => 2]);
});

it('returns 404 for a customer account', function () {
    actingAsAdmin();

    $this->getJson('/api/admin/merchants/'.User::factory()->customer()->create()->id.'/wallet')->assertNotFound();
});

it('lists the whole ledger filtered by merchant', function () {
    actingAsAdmin();
    $merchant = User::factory()->merchant()->create();
    $wallets = app(WalletService::class);
    $wallets->credit($merchant, 50, WalletTransactionType::TopUp);
    $wallets->credit(User::factory()->merchant()->create(), 50, WalletTransactionType::TopUp);

    $this->getJson("/api/admin/wallet-transactions?merchant_id={$merchant->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.merchant.phone', $merchant->phone);
});
