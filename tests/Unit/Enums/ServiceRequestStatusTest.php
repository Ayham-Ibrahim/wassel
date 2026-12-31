<?php

use App\Enums\ServiceRequestStatus;

test('final statuses allow no further transitions', function (ServiceRequestStatus $status) {
    expect($status->allowedTransitions())->toBe([]);
})->with([ServiceRequestStatus::Completed, ServiceRequestStatus::Cancelled]);

test('a request with a selected offer cannot be cancelled directly', function () {
    expect(ServiceRequestStatus::Selected->canTransitionTo(ServiceRequestStatus::Cancelled))->toBeFalse()
        ->and(ServiceRequestStatus::Selected->canTransitionTo(ServiceRequestStatus::CancellationPending))->toBeTrue();
});

test('an approved selection cancellation reopens the request for offers', function () {
    expect(ServiceRequestStatus::CancellationPending->canTransitionTo(ServiceRequestStatus::ReceivingOffers))->toBeTrue();
});

test('after the deadline a request awaits selection only when offers arrived in time', function () {
    expect(ServiceRequestStatus::afterDeadline(3))->toBe(ServiceRequestStatus::AwaitingSelection)
        ->and(ServiceRequestStatus::afterDeadline(0))->toBe(ServiceRequestStatus::Expired);
});

test('offers that arrived before the deadline stay selectable but a request without offers does not', function () {
    expect(ServiceRequestStatus::AwaitingSelection->canTransitionTo(ServiceRequestStatus::Selected))->toBeTrue()
        ->and(ServiceRequestStatus::Expired->canTransitionTo(ServiceRequestStatus::Selected))->toBeFalse()
        ->and(ServiceRequestStatus::AwaitingSelection->isAcceptingOffers())->toBeFalse();
});
