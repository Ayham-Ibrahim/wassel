<?php

use App\Enums\OfferStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\WalletTransactionType;
use App\Models\Admin;
use App\Models\CategoryFee;
use App\Models\MerchantProfile;
use App\Models\MerchantWallet;
use App\Models\Offer;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\ServiceRequests\ServiceRequestService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Authenticate as a merchant who has completed the business profile.
 */
function actingAsProfiledMerchant(int $balance = 0): User
{
    $merchant = MerchantProfile::factory()->create()->user;
    MerchantWallet::factory()->for($merchant)->withBalance($balance)->create();

    return actingAsMerchant($merchant);
}

/**
 * @return array<string, mixed>
 */
function offerPayload(array $overrides = []): array
{
    return [
        'amount' => 250000,
        'execution_days' => 3,
        'description' => 'تركيب وصيانة كاملة مع ضمان لمدة شهر',
        ...$overrides,
    ];
}

describe('submitting an offer', function () {
    it('creates the offer, charges the category offer fee and moves the request to offers received', function () {
        Storage::fake('public');
        $merchant = actingAsProfiledMerchant(balance: 20);
        $serviceRequest = ServiceRequest::factory()->published()->create();
        CategoryFee::factory()->for($serviceRequest->category)->create(['offer_fee_points' => 5]);

        $this->post("/api/merchant/requests/{$serviceRequest->id}/offers", offerPayload([
            'attachments' => [UploadedFile::fake()->image('work.jpg')],
        ]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.fee_points', 5)
            ->assertJsonPath('data.currency', 'SYP')
            ->assertJsonCount(1, 'data.attachments');

        $offer = Offer::sole();
        expect($merchant->wallet->refresh()->balance)->toBe(15)
            ->and($offer->feeTransaction->type)->toBe(WalletTransactionType::OfferFee)
            ->and($serviceRequest->refresh()->offers_count)->toBe(1)
            ->and($serviceRequest->status)->toBe(ServiceRequestStatus::OffersReceived);
        Storage::disk('public')->assertExists($offer->attachments->first()->path);
    });

    it('refuses the offer when the balance does not cover the fee', function () {
        actingAsProfiledMerchant(balance: 2);
        $serviceRequest = ServiceRequest::factory()->published()->create();
        CategoryFee::factory()->for($serviceRequest->category)->create(['offer_fee_points' => 5]);

        $this->postJson("/api/merchant/requests/{$serviceRequest->id}/offers", offerPayload())
            ->assertStatus(409)
            ->assertJsonPath('errors.code', 'insufficient_balance');

        expect(Offer::count())->toBe(0)
            ->and($serviceRequest->refresh()->offers_count)->toBe(0);
    });

    it('allows one offer per merchant in each cycle', function () {
        actingAsProfiledMerchant();
        $serviceRequest = ServiceRequest::factory()->published()->create();

        $this->postJson("/api/merchant/requests/{$serviceRequest->id}/offers", offerPayload())->assertCreated();
        $this->postJson("/api/merchant/requests/{$serviceRequest->id}/offers", offerPayload())
            ->assertStatus(409)
            ->assertJsonPath('errors.code', 'offer_already_submitted');
    });

    it('refuses an offer once the deadline has passed', function () {
        actingAsProfiledMerchant();
        $serviceRequest = ServiceRequest::factory()->published()->create();
        $this->travelTo($serviceRequest->offers_deadline_at->addMinute());

        $this->postJson("/api/merchant/requests/{$serviceRequest->id}/offers", offerPayload())
            ->assertStatus(409)
            ->assertJsonPath('errors.code', 'request_not_accepting_offers');
    });

    it('returns 404 for a hidden request', function () {
        actingAsProfiledMerchant();
        $serviceRequest = ServiceRequest::factory()->published()->create(['is_hidden' => true]);

        $this->postJson("/api/merchant/requests/{$serviceRequest->id}/offers", offerPayload())->assertNotFound();
    });

    it('refuses an offer on the merchant\'s own customer request', function () {
        $merchant = actingAsProfiledMerchant();
        $customer = User::factory()->customer()->create(['phone' => $merchant->phone]);
        $serviceRequest = ServiceRequest::factory()->published()->for($customer, 'customer')->create();

        $this->postJson("/api/merchant/requests/{$serviceRequest->id}/offers", offerPayload())
            ->assertStatus(409)
            ->assertJsonPath('errors.code', 'own_request');
    });

    it('requires a completed business profile', function () {
        actingAsMerchant();
        $serviceRequest = ServiceRequest::factory()->published()->create();

        $this->postJson("/api/merchant/requests/{$serviceRequest->id}/offers", offerPayload())
            ->assertStatus(409)
            ->assertJsonPath('errors.code', 'profile_not_completed');
    });

    it('validates the offer fields', function () {
        actingAsProfiledMerchant();
        $serviceRequest = ServiceRequest::factory()->published()->create();

        $this->postJson("/api/merchant/requests/{$serviceRequest->id}/offers", ['amount' => 0, 'description' => 'قصير'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount', 'execution_days', 'description'], 'errors');
    });
});

describe('managing an offer', function () {
    it('lets the merchant edit a pending offer without charging again', function () {
        $merchant = actingAsProfiledMerchant();
        $offer = Offer::factory()->forMerchant($merchant)->create();

        $this->patchJson("/api/merchant/offers/{$offer->id}", ['amount' => 199000])
            ->assertOk()
            ->assertJsonPath('data.amount', '199000.00');
    });

    it('withdraws the last offer and returns the request to receiving offers', function () {
        Storage::fake('public');
        $merchant = actingAsProfiledMerchant();
        $serviceRequest = ServiceRequest::factory()->published()->create();
        $this->postJson("/api/merchant/requests/{$serviceRequest->id}/offers", offerPayload())->assertCreated();

        $this->postJson('/api/merchant/offers/'.Offer::sole()->id.'/withdraw')
            ->assertOk()
            ->assertJsonPath('data.status', 'withdrawn');

        expect($serviceRequest->refresh()->offers_count)->toBe(0)
            ->and($serviceRequest->status)->toBe(ServiceRequestStatus::ReceivingOffers)
            ->and($merchant->offers()->sole()->withdrawn_at)->not->toBeNull();
    });

    it('refuses to edit an offer after the deadline', function () {
        $merchant = actingAsProfiledMerchant();
        $offer = Offer::factory()->forMerchant($merchant)->create();
        $this->travelTo($offer->serviceRequest->offers_deadline_at->addMinute());

        $this->patchJson("/api/merchant/offers/{$offer->id}", ['amount' => 1000])
            ->assertStatus(409)
            ->assertJsonPath('errors.code', 'request_not_accepting_offers');
    });

    it('hides other merchants\' offers', function () {
        actingAsProfiledMerchant();
        $offer = Offer::factory()->create();

        $this->getJson("/api/merchant/offers/{$offer->id}")->assertNotFound();
        $this->patchJson("/api/merchant/offers/{$offer->id}", ['amount' => 1000])->assertNotFound();
    });

    it('lists the merchant\'s offers filtered by status', function () {
        $merchant = actingAsProfiledMerchant();
        $pending = Offer::factory()->forMerchant($merchant)->create();
        Offer::factory()->forMerchant($merchant)->withdrawn()->create();
        Offer::factory()->create();

        $this->getJson('/api/merchant/offers?status=pending')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$pending->id]);
    });
});

describe('offers across the request lifecycle', function () {
    it('expires pending offers of the old cycle when the request is reopened', function () {
        $offer = Offer::factory()->create();
        $serviceRequest = $offer->serviceRequest;
        $serviceRequest->forceFill(['offers_count' => 1])->save();
        $this->travelTo($serviceRequest->offers_deadline_at->addMinute());
        $service = app(ServiceRequestService::class);
        $service->closeOffersWindow($serviceRequest);

        $service->reopen($serviceRequest->refresh());

        expect($offer->refresh()->status)->toBe(OfferStatus::Expired)
            ->and($serviceRequest->refresh()->cycle)->toBe(2)
            ->and($serviceRequest->offers_count)->toBe(0);
    });

    it('expires pending offers when an admin cancels the request', function () {
        $offer = Offer::factory()->create();

        app(ServiceRequestService::class)->cancelByAdmin(Admin::factory()->create(), $offer->serviceRequest, 'طلب مخالف');

        expect($offer->refresh()->status)->toBe(OfferStatus::Expired);
    });

    it('lets the merchant offer again in the new cycle', function () {
        $merchant = actingAsProfiledMerchant();
        $serviceRequest = ServiceRequest::factory()->published()->create(['cycle' => 2]);
        Offer::factory()->forMerchant($merchant)->for($serviceRequest)->create(['cycle' => 1, 'status' => OfferStatus::Expired]);

        $this->postJson("/api/merchant/requests/{$serviceRequest->id}/offers", offerPayload())
            ->assertCreated()
            ->assertJsonPath('data.cycle', 2);
    });

    it('shows the merchant\'s current offer and the offer fee in the request feed', function () {
        $merchant = actingAsProfiledMerchant();
        $serviceRequest = ServiceRequest::factory()->published()->create();
        CategoryFee::factory()->for($serviceRequest->category)->create(['offer_fee_points' => 7]);
        $offer = Offer::factory()->forMerchant($merchant)->for($serviceRequest)->create();

        $this->getJson("/api/merchant/requests/{$serviceRequest->id}")
            ->assertOk()
            ->assertJsonPath('data.offer_fee_points', 7)
            ->assertJsonPath('data.my_offer.id', $offer->id);
    });
});
