<?php

namespace App\Http\Controllers\Admin\Offers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Offers\IndexOfferRequest;
use App\Http\Resources\OfferResource;
use App\Models\Offer;
use App\Services\Offers\OfferService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/**
 * Every offer on the platform, for monitoring (SRS §8.6).
 */
class OfferController extends Controller
{
    public function index(IndexOfferRequest $request): JsonResponse
    {
        $offers = Offer::with([...OfferService::DETAIL_RELATIONS, 'serviceRequest.category', 'serviceRequest.city'])
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->input('status')))
            ->when($request->filled('service_request_id'), fn (Builder $query) => $query->where('service_request_id', $request->integer('service_request_id')))
            ->when($request->filled('merchant_id'), fn (Builder $query) => $query->where('merchant_id', $request->integer('merchant_id')))
            ->when($request->filled('from'), fn (Builder $query) => $query->where('created_at', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn (Builder $query) => $query->where('created_at', '<=', $request->date('to')->endOfDay()))
            ->latest('id')
            ->paginate($request->integer('per_page', 25));

        return $this->paginate($offers, resourceClass: OfferResource::class);
    }

    public function show(int $offer): JsonResponse
    {
        $offer = Offer::with([...OfferService::DETAIL_RELATIONS, 'serviceRequest.category', 'serviceRequest.city', 'feeTransaction'])->findOrFail($offer);

        return $this->success(new OfferResource($offer));
    }
}
