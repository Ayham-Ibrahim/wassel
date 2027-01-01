<?php

use App\Enums\OfferStatus;
use App\Models\Offer;
use App\Models\ServiceRequest;

it('lists the current cycle offers on the customer\'s request without withdrawn ones', function () {
    $customer = actingAsCustomer();
    $serviceRequest = ServiceRequest::factory()->published()->for($customer, 'customer')->create(['cycle' => 2]);
    $current = Offer::factory()->for($serviceRequest)->create(['cycle' => 2]);
    Offer::factory()->for($serviceRequest)->withdrawn()->create(['cycle' => 2]);
    Offer::factory()->for($serviceRequest)->create(['cycle' => 1, 'status' => OfferStatus::Expired]);

    $this->getJson("/api/customer/requests/{$serviceRequest->id}/offers")
        ->assertOk()
        ->assertJsonPath('data.*.id', [$current->id]);
});

it('sorts offers by price and execution time', function (string $sort, array $expectedAmounts) {
    $customer = actingAsCustomer();
    $serviceRequest = ServiceRequest::factory()->published()->for($customer, 'customer')->create();
    Offer::factory()->for($serviceRequest)->create(['amount' => 300, 'execution_days' => 1]);
    Offer::factory()->for($serviceRequest)->create(['amount' => 100, 'execution_days' => 9]);
    Offer::factory()->for($serviceRequest)->create(['amount' => 200, 'execution_days' => 5]);

    $this->getJson("/api/customer/requests/{$serviceRequest->id}/offers?sort={$sort}")
        ->assertJsonPath('data.*.amount', $expectedAmounts);
})->with([
    'lowest price' => ['lowest_price', ['100.00', '200.00', '300.00']],
    'highest price' => ['highest_price', ['300.00', '200.00', '100.00']],
    'fastest' => ['fastest', ['300.00', '200.00', '100.00']],
]);

it('shows the merchant business card without contact details or fees', function () {
    $customer = actingAsCustomer();
    $serviceRequest = ServiceRequest::factory()->published()->for($customer, 'customer')->create();
    $offer = Offer::factory()->for($serviceRequest)->create(['fee_points' => 5]);

    $data = $this->getJson("/api/customer/offers/{$offer->id}")->assertOk()->json('data');

    expect($data['merchant'])->toHaveKeys(['business_name', 'is_verified', 'rating_avg'])
        ->and($data['merchant'])->not->toHaveKeys(['phone', 'name'])
        ->and($data)->not->toHaveKey('fee_points')
        ->and(json_encode($data))->not->toContain($offer->merchant->phone);
});

it('returns 404 for offers on another customer\'s request', function () {
    actingAsCustomer();
    $offer = Offer::factory()->create();

    $this->getJson("/api/customer/offers/{$offer->id}")->assertNotFound();
    $this->getJson("/api/customer/requests/{$offer->service_request_id}/offers")->assertNotFound();
});
