<?php

namespace App\Http\Controllers\Admin\ServiceRequests;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequests\ReasonRequest;
use App\Http\Resources\ServiceRequestResource;
use App\Models\ServiceRequest;
use App\Services\ServiceRequests\ServiceRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Hide a violating request from the merchant app (store) or show it again (destroy).
 */
class HiddenServiceRequestController extends Controller
{
    public function __construct(private readonly ServiceRequestService $serviceRequestService) {}

    public function store(ReasonRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $this->serviceRequestService->hide($request->user(), $serviceRequest, $request->validated('reason'));

        return $this->success(new ServiceRequestResource($serviceRequest), 'تم إخفاء الطلب');
    }

    public function destroy(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $this->serviceRequestService->unhide($request->user(), $serviceRequest);

        return $this->success(new ServiceRequestResource($serviceRequest), 'تم إظهار الطلب');
    }
}
