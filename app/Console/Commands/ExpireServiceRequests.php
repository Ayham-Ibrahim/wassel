<?php

namespace App\Console\Commands;

use App\Enums\ServiceRequestStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\ServiceRequest;
use App\Services\ServiceRequests\ServiceRequestService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('requests:expire')]
#[Description('Close requests whose offers deadline passed: awaiting selection if offers arrived, otherwise expired')]
class ExpireServiceRequests extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ServiceRequestService $serviceRequestService): int
    {
        $expiredCount = 0;

        ServiceRequest::query()
            ->whereIn('status', ServiceRequestStatus::acceptingOffers())
            ->where('offers_deadline_at', '<=', now())
            ->chunkById(200, function ($serviceRequests) use ($serviceRequestService, &$expiredCount): void {
                foreach ($serviceRequests as $serviceRequest) {
                    try {
                        $serviceRequestService->closeOffersWindow($serviceRequest);
                        $expiredCount++;
                    } catch (InvalidStatusTransitionException) {
                        // Another workflow changed the status first; nothing to expire.
                    }
                }
            });

        $this->info("Closed {$expiredCount} request(s) whose offers deadline passed.");

        return self::SUCCESS;
    }
}
