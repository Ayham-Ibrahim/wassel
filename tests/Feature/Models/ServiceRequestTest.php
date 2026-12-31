<?php

use App\Enums\ServiceRequestStatus;
use App\Models\Area;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\User;

it('assigns a reference number based on the id when created', function () {
    $serviceRequest = ServiceRequest::factory()->create();

    expect($serviceRequest->fresh()->reference_no)->toBe(sprintf('REQ-%06d', $serviceRequest->id));
});

it('ignores workflow columns during mass assignment', function () {
    $serviceType = ServiceType::factory()->create();
    $area = Area::factory()->create();

    $serviceRequest = ServiceRequest::create([
        'customer_id' => User::factory()->customer()->create()->id,
        'main_category_id' => $serviceType->category->parent_id,
        'category_id' => $serviceType->category_id,
        'service_type_id' => $serviceType->id,
        'city_id' => $area->city_id,
        'area_id' => $area->id,
        'title' => 'تركيب سخان',
        'description' => 'تركيب سخان كهربائي في الحمام',
        'offer_duration_hours' => 48,
        'status' => ServiceRequestStatus::Selected->value,
        'offers_count' => 10,
        'is_hidden' => true,
    ]);

    $serviceRequest->refresh();

    expect($serviceRequest->status)->toBe(ServiceRequestStatus::Draft)
        ->and($serviceRequest->offers_count)->toBe(0)
        ->and($serviceRequest->is_hidden)->toBeFalse();
});

it('lists only visible published requests whose offer window is still open', function () {
    $open = ServiceRequest::factory()->published()->create();
    ServiceRequest::factory()->create();
    ServiceRequest::factory()->expired()->create();
    ServiceRequest::factory()->published()->create(['offers_deadline_at' => now()->subMinute()]);
    ServiceRequest::factory()->published()->create(['is_hidden' => true]);

    expect(ServiceRequest::openForOffers()->pluck('id')->all())->toBe([$open->id]);
});

it('records the actor of a status change using its morph alias', function () {
    $serviceRequest = ServiceRequest::factory()->create();

    $serviceRequest->statusHistories()->create([
        'from_status' => ServiceRequestStatus::Draft,
        'to_status' => ServiceRequestStatus::ReceivingOffers,
        'changed_by_type' => $serviceRequest->customer->getMorphClass(),
        'changed_by_id' => $serviceRequest->customer_id,
    ]);

    $this->assertDatabaseHas('request_status_histories', [
        'service_request_id' => $serviceRequest->id,
        'changed_by_type' => 'user',
        'to_status' => 'receiving_offers',
    ]);
});
