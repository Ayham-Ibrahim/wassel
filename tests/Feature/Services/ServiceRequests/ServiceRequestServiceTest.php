<?php

use App\Enums\ServiceRequestStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\ServiceRequest;
use App\Services\ServiceRequests\ServiceRequestService;

describe('reopen', function () {
    it('starts a new offers cycle with a fresh deadline', function (ServiceRequestStatus $status) {
        $this->freezeSecond();
        $serviceRequest = ServiceRequest::factory()->published()->create(['offer_duration_hours' => 48]);
        $serviceRequest->forceFill(['status' => $status, 'offers_count' => 3, 'offers_deadline_at' => now()->subDay()])->save();

        app(ServiceRequestService::class)->reopen($serviceRequest);

        expect($serviceRequest->fresh())
            ->status->toBe(ServiceRequestStatus::ReceivingOffers)
            ->cycle->toBe(2)
            ->offers_count->toBe(0)
            ->offers_deadline_at->toEqual(now()->addHours(48));
    })->with([
        ServiceRequestStatus::AwaitingSelection,
        ServiceRequestStatus::Expired,
        ServiceRequestStatus::CancellationPending,
    ]);

    it('refuses to reopen a request that is still open or finished', function (ServiceRequestStatus $status) {
        $serviceRequest = ServiceRequest::factory()->published()->create();
        $serviceRequest->forceFill(['status' => $status])->save();

        expect(fn () => app(ServiceRequestService::class)->reopen($serviceRequest))
            ->toThrow(InvalidStatusTransitionException::class);
        expect($serviceRequest->fresh()->cycle)->toBe(1);
    })->with([
        ServiceRequestStatus::ReceivingOffers,
        ServiceRequestStatus::Completed,
        ServiceRequestStatus::Cancelled,
    ]);
});
