<?php

use App\Enums\ServiceRequestStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\CategoryField;
use App\Models\Offer;
use App\Models\ServiceRequest;
use App\Models\TopUpRequest;
use App\Models\User;
use App\Models\WalletTransaction;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    $this->seed(AdminSeeder::class);
});

it('creates demo accounts in every state the apps need to handle', function () {
    $this->seed(DemoSeeder::class);

    $merchants = User::merchants()->with('merchantProfile')->get()->keyBy('phone');

    expect(User::customers()->where('phone', DemoSeeder::SUSPENDED_CUSTOMER_PHONE)->sole()->status)->toBe(UserStatus::Suspended)
        ->and(User::customers()->whereNotNull('phone_verified_at')->count())->toBe(3)
        ->and($merchants[DemoSeeder::VERIFIED_MERCHANT_PHONE]->merchantProfile->verification_status)->toBe(VerificationStatus::Verified)
        ->and($merchants[DemoSeeder::MERCHANT_PHONE]->merchantProfile->verification_status)->toBe(VerificationStatus::NotVerified)
        ->and($merchants[DemoSeeder::NEW_MERCHANT_PHONE]->merchantProfile)->toBeNull();
});

it('creates open, expired and cancelled requests with answers and images', function () {
    $this->seed(DemoSeeder::class);

    expect(ServiceRequest::openForOffers()->count())->toBe(6)
        ->and(ServiceRequest::where('status', ServiceRequestStatus::Expired)->count())->toBe(1)
        ->and(ServiceRequest::where('status', ServiceRequestStatus::Cancelled)->count())->toBe(1)
        ->and(ServiceRequest::has('answers')->count())->toBe(4)
        ->and(ServiceRequest::has('attachments')->count())->toBe(3)
        ->and(CategoryField::whereNotNull('service_type_id')->count())->toBe(1);
});

it('shows the open demo requests of the merchant categories in the merchant feed', function () {
    $this->seed(DemoSeeder::class);
    actingAsMerchant(User::merchants()->where('phone', DemoSeeder::VERIFIED_MERCHANT_PHONE)->sole());

    $this->getJson(route('merchant.requests.index', ['my_categories' => 1]))
        ->assertOk()
        ->assertJsonPath('meta.total', 2);
});

it('gives the merchants balances, one offer each and a pending top-up', function () {
    $this->seed(DemoSeeder::class);
    $merchants = User::merchants()->with('wallet')->get()->keyBy('phone');

    expect($merchants[DemoSeeder::VERIFIED_MERCHANT_PHONE]->wallet->balance)->toBe(98)
        ->and($merchants[DemoSeeder::MERCHANT_PHONE]->wallet->balance)->toBe(20)
        ->and(Offer::count())->toBe(2)
        ->and(ServiceRequest::where('status', ServiceRequestStatus::OffersReceived)->count())->toBe(2)
        ->and(TopUpRequest::where('status', 'pending_review')->count())->toBe(1);
});

it('can run again without duplicating anything', function () {
    $this->seed(DemoSeeder::class);
    $counts = fn () => [User::count(), ServiceRequest::count(), CategoryField::count(), Offer::count(), TopUpRequest::count(), WalletTransaction::count()];
    $before = $counts();

    $this->seed(DemoSeeder::class);

    expect($counts())->toBe($before);
});

it('refuses to seed a production server that is not a testing server', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['munaqasa.otp.expose_code' => false]);

    app(DemoSeeder::class)->run();

    expect(User::count())->toBe(0)->and(ServiceRequest::count())->toBe(0);
});

it('skips demo offers on requests that closed since the first run', function () {
    $this->seed(DemoSeeder::class);
    Offer::query()->delete();
    $this->travel(8)->days();

    $this->seed(DemoSeeder::class);

    expect(Offer::count())->toBe(0);
});
