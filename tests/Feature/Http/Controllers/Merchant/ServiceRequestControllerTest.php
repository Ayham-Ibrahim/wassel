<?php

use App\Enums\ServiceRequestStatus;
use App\Models\MerchantProfile;
use App\Models\ServiceRequest;
use App\Models\ServiceType;

it('lists only requests that are open for offers', function () {
    actingAsMerchant();
    $open = ServiceRequest::factory()->published()->create();
    ServiceRequest::factory()->create();
    ServiceRequest::factory()->expired()->create();
    ServiceRequest::factory()->published()->create(['is_hidden' => true]);
    ServiceRequest::factory()->published()->create(['offers_deadline_at' => now()->subMinute()]);

    $this->getJson('/api/merchant/requests')->assertOk()->assertJsonPath('data.*.id', [$open->id]);
});

it('hides the customer and the exact location from merchants', function () {
    actingAsMerchant();
    $serviceRequest = ServiceRequest::factory()->published()->create(['address_details' => 'شارع بغداد', 'latitude' => 33.5]);

    $data = $this->getJson("/api/merchant/requests/{$serviceRequest->id}")->assertOk()->json('data');

    expect($data)->not->toHaveKeys(['address_details', 'latitude', 'longitude', 'customer'])
        ->and(json_encode($data))->not->toContain($serviceRequest->customer->phone);
});

it('matches a main category filter against requests in its subcategories', function () {
    actingAsMerchant();
    $serviceType = ServiceType::factory()->create();
    $matching = ServiceRequest::factory()->published()->for($serviceType)->create();
    ServiceRequest::factory()->published()->create();

    $this->getJson('/api/merchant/requests?category_id='.$serviceType->category->parent_id)
        ->assertJsonPath('data.*.id', [$matching->id]);
});

it('limits the list to the merchant\'s own categories on request', function () {
    $merchant = actingAsMerchant();
    $serviceType = ServiceType::factory()->create();
    MerchantProfile::factory()->for($merchant)->create()->categories()->attach($serviceType->category->parent_id);
    $matching = ServiceRequest::factory()->published()->for($serviceType)->create();
    ServiceRequest::factory()->published()->create();

    $this->getJson('/api/merchant/requests?my_categories=1')->assertJsonPath('data.*.id', [$matching->id]);
});

it('returns 404 for a request that is no longer open', function (string $state) {
    actingAsMerchant();
    $serviceRequest = match ($state) {
        'draft' => ServiceRequest::factory()->create(),
        'expired' => ServiceRequest::factory()->expired()->create(),
        'cancelled' => ServiceRequest::factory()->create(['status' => ServiceRequestStatus::Cancelled]),
    };

    $this->getJson("/api/merchant/requests/{$serviceRequest->id}")->assertNotFound();
})->with(['draft', 'expired', 'cancelled']);

it('forbids customers from browsing merchant requests with 403', function () {
    actingAsCustomer();

    $this->getJson('/api/merchant/requests')->assertForbidden();
});
