<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\IndexServiceRequestRequest;
use App\Http\Requests\Customer\StoreServiceRequestRequest;
use App\Http\Resources\ServiceRequestResource;
use App\Services\ServiceRequests\ServiceRequestService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer's own requests ("طلباتي"). Every query is scoped to the authenticated customer,
 * so another customer's request is indistinguishable from a missing one (404).
 */
class ServiceRequestController extends Controller
{
    public function __construct(private readonly ServiceRequestService $serviceRequestService) {}

    public function index(IndexServiceRequestRequest $request): JsonResponse
    {
        $serviceRequests = $request->user()->serviceRequests()
            ->with(ServiceRequestService::LIST_RELATIONS)
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->input('status')))
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return $this->paginate($serviceRequests, resourceClass: ServiceRequestResource::class);
    }

    public function store(StoreServiceRequestRequest $request): JsonResponse
    {
        $serviceRequest = $this->serviceRequestService->createAndPublish(
            $request->user(),
            $request->safe()->except('images'),
            $request->file('images', []),
        );

        return $this->success(
            new ServiceRequestResource($serviceRequest->load(ServiceRequestService::DETAIL_RELATIONS)),
            'تم نشر الطلب بنجاح',
            201,
        );
    }

    public function show(Request $request, int $serviceRequest): JsonResponse
    {
        $serviceRequest = $request->user()->serviceRequests()
            ->with(ServiceRequestService::DETAIL_RELATIONS)
            ->findOrFail($serviceRequest);

        return $this->success(new ServiceRequestResource($serviceRequest));
    }
}
