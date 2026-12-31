<?php

use App\Enums\ServiceRequestStatus;
use App\Models\ServiceRequest;

it('expires overdue requests without offers and logs the change as a system action', function () {
    $overdue = ServiceRequest::factory()->published()->create(['offers_deadline_at' => now()->subMinute()]);
    $stillOpen = ServiceRequest::factory()->published()->create();

    $this->artisan('requests:expire')->assertSuccessful();

    expect($overdue->fresh()->status)->toBe(ServiceRequestStatus::Expired)
        ->and($stillOpen->fresh()->status)->toBe(ServiceRequestStatus::ReceivingOffers);
    $this->assertDatabaseHas('request_status_histories', [
        'service_request_id' => $overdue->id,
        'to_status' => 'expired',
        'changed_by_type' => null,
    ]);
});

it('moves overdue requests that received offers to awaiting the customer selection', function () {
    $overdue = ServiceRequest::factory()->published()->create(['offers_deadline_at' => now()->subMinute()]);
    $overdue->forceFill(['status' => ServiceRequestStatus::OffersReceived, 'offers_count' => 2])->save();

    $this->artisan('requests:expire')->assertSuccessful();

    expect($overdue->fresh()->status)->toBe(ServiceRequestStatus::AwaitingSelection);
});

it('leaves requests that are not accepting offers untouched', function () {
    $selected = ServiceRequest::factory()->create(['offers_deadline_at' => now()->subDay()]);
    $selected->forceFill(['status' => ServiceRequestStatus::Selected])->save();

    $this->artisan('requests:expire')->assertSuccessful();

    expect($selected->fresh()->status)->toBe(ServiceRequestStatus::Selected);
});
