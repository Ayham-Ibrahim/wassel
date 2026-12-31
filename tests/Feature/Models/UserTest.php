<?php

use App\Enums\AccountType;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

it('allows the same phone number to register as both a customer and a merchant', function () {
    $customer = User::factory()->customer()->create(['phone' => '+963911111111']);
    $merchant = User::factory()->merchant()->create(['phone' => '+963911111111']);

    expect($customer->account_type)->toBe(AccountType::Customer)
        ->and($merchant->account_type)->toBe(AccountType::Merchant);
});

it('rejects a duplicate phone number within the same account type', function () {
    User::factory()->merchant()->create(['phone' => '+963922222222']);

    User::factory()->merchant()->create(['phone' => '+963922222222']);
})->throws(UniqueConstraintViolationException::class);

it('stores the user morph alias instead of the class name on api tokens', function () {
    $user = User::factory()->create();

    $user->createToken('customer-app');

    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_type' => 'user',
        'tokenable_id' => $user->id,
    ]);
});
