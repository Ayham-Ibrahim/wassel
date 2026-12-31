<?php

use App\Enums\OtpPurpose;
use App\Models\Admin;
use App\Models\User;
use App\Services\Auth\OtpSenders\OtpSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Authenticate the test as an active dashboard admin.
 */
function actingAsAdmin(?Admin $admin = null): Admin
{
    $admin ??= Admin::factory()->create();

    Sanctum::actingAs($admin, ['admin']);

    return $admin;
}

/**
 * Authenticate the test as an active customer.
 */
function actingAsCustomer(?User $customer = null): User
{
    $customer ??= User::factory()->customer()->create();

    Sanctum::actingAs($customer, ['customer']);

    return $customer;
}

/**
 * Authenticate the test as an active merchant.
 */
function actingAsMerchant(?User $merchant = null): User
{
    $merchant ??= User::factory()->merchant()->create();

    Sanctum::actingAs($merchant, ['merchant']);

    return $merchant;
}

/**
 * Swap the OTP channel for an in-memory fake that records every code it "sends".
 */
function fakeOtpSender(bool $delivers = true): FakeOtpSender
{
    $sender = new FakeOtpSender($delivers);

    app()->instance(OtpSender::class, $sender);

    return $sender;
}

class FakeOtpSender implements OtpSender
{
    /** @var array<int, array{phone: string, code: string, purpose: OtpPurpose}> */
    public array $sent = [];

    public function __construct(private readonly bool $delivers = true) {}

    public function send(string $phone, string $code, OtpPurpose $purpose): bool
    {
        if ($this->delivers) {
            $this->sent[] = ['phone' => $phone, 'code' => $code, 'purpose' => $purpose];
        }

        return $this->delivers;
    }

    public function lastCodeFor(string $phone): ?string
    {
        $messages = array_values(array_filter($this->sent, fn (array $message) => $message['phone'] === $phone));

        return end($messages)['code'] ?? null;
    }
}
