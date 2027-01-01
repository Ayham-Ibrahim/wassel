<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\IndexServiceRequestRequest;
use App\Http\Resources\ServiceRequestResource;
use App\Models\ServiceRequest;
use App\Services\ServiceRequests\ServiceRequestService;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Requests a merchant can currently bid on: published, not hidden, offer window still open.
 */
class ServiceRequestController extends Controller
{
    public function index(IndexServiceRequestRequest $request): JsonResponse
    {
        $merchantCategoryIds = $request->boolean('my_categories')
            ? $request->user()->merchantProfile?->categories()->pluck('categories.id')->all() ?? []
            : null;

        $serviceRequests = ServiceRequest::openForOffers()
            ->with([...ServiceRequestService::LIST_RELATIONS, ...$this->myOffers($request)])
            ->when($request->filled('category_id'), fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('category_id', $request->integer('category_id'))
                ->orWhere('main_category_id', $request->integer('category_id'))))
            ->when($merchantCategoryIds !== null, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereIn('category_id', $merchantCategoryIds)
                ->orWhereIn('main_category_id', $merchantCategoryIds)))
            ->when($request->filled('service_type_id'), fn (Builder $query) => $query->where('service_type_id', $request->integer('service_type_id')))
            ->when($request->filled('city_id'), fn (Builder $query) => $query->where('city_id', $request->integer('city_id')))
            ->when($request->filled('area_id'), fn (Builder $query) => $query->where('area_id', $request->integer('area_id')))
            ->when($request->filled('is_urgent'), fn (Builder $query) => $query->where('is_urgent', $request->boolean('is_urgent')))
            ->when($request->filled('published_from'), fn (Builder $query) => $query->where('published_at', '>=', $request->date('published_from')))
            ->when(
                $request->input('sort') === 'deadline',
                fn (Builder $query) => $query->orderBy('offers_deadline_at'),
                fn (Builder $query) => $query->latest('published_at'),
            )
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 15));

        return $this->paginate($serviceRequests, resourceClass: ServiceRequestResource::class);
    }

    public function show(Request $request, int $serviceRequest): JsonResponse
    {
        $serviceRequest = ServiceRequest::openForOffers()
            ->with([...ServiceRequestService::DETAIL_RELATIONS, ...$this->myOffers($request)])
            ->findOrFail($serviceRequest);

        return $this->success(new ServiceRequestResource($serviceRequest));
    }

    /**
     * Load the merchant's own offers so each request shows whether they already offered.
     *
     * @return array<string, Closure>
     */
    private function myOffers(Request $request): array
    {
        return ['offers' => fn (HasMany $query) => $query->where('merchant_id', $request->user()->id)];
    }
}
