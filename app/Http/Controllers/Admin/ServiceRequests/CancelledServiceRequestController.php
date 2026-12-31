<?php

namespace App\Http\Controllers\Admin\ServiceRequests;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequests\ReasonRequest;
use App\Http\Resources\ServiceRequestResource;
use App\Models\ServiceRequest;
use App\Services\ServiceRequests\ServiceRequestService;
use Illuminate\Http\JsonResponse;

/**
 * Cancel a request on the admin's decision (SRS §8.8). Requests with a selected offer go through
 * the selection-cancellation workflow instead, so the status transition rules reject them (409).
 */
class CancelledServiceRequestController extends Controller
{
    public function __construct(private readonly ServiceRequestService $serviceRequestService) {}

    public function store(ReasonRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $this->serviceRequestService->cancelByAdmin($request->user(), $serviceRequest, $request->validated('reason'));

        return $this->success(new ServiceRequestResource($serviceRequest), 'تم إلغاء الطلب');
    }
}
