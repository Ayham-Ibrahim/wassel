<?php

namespace App\Http\Controllers\Admin\ServiceRequests;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequests\IndexServiceRequestRequest;
use App\Http\Resources\ServiceRequestResource;
use App\Models\ServiceRequest;
use App\Services\ServiceRequests\ServiceRequestService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class ServiceRequestController extends Controller
{
    public function index(IndexServiceRequestRequest $request): JsonResponse
    {
        $search = $request->string('search')->trim()->toString();

        $serviceRequests = ServiceRequest::query()
            ->with([...ServiceRequestService::LIST_RELATIONS, 'customer'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('reference_no', $search)
                ->orWhere('title', 'like', "%{$search}%")))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->input('status')))
            ->when($request->filled('category_id'), fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('category_id', $request->integer('category_id'))
                ->orWhere('main_category_id', $request->integer('category_id'))))
            ->when($request->filled('city_id'), fn (Builder $query) => $query->where('city_id', $request->integer('city_id')))
            ->when($request->filled('area_id'), fn (Builder $query) => $query->where('area_id', $request->integer('area_id')))
            ->when($request->filled('customer_id'), fn (Builder $query) => $query->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('is_hidden'), fn (Builder $query) => $query->where('is_hidden', $request->boolean('is_hidden')))
            ->when($request->filled('is_urgent'), fn (Builder $query) => $query->where('is_urgent', $request->boolean('is_urgent')))
            ->when($request->filled('from'), fn (Builder $query) => $query->where('created_at', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn (Builder $query) => $query->where('created_at', '<=', $request->date('to')->endOfDay()))
            ->latest('id')
            ->paginate($request->integer('per_page', 25));

        return $this->paginate($serviceRequests, resourceClass: ServiceRequestResource::class);
    }

    public function show(ServiceRequest $serviceRequest): JsonResponse
    {
        $serviceRequest->load([
            ...ServiceRequestService::DETAIL_RELATIONS,
            'customer',
            'statusHistories' => fn ($query) => $query->latest('id'),
        ]);

        return $this->success(new ServiceRequestResource($serviceRequest));
    }
}
