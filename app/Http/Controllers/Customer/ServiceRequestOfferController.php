<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Offers\IndexOfferRequest;
use App\Http\Resources\OfferResource;
use App\Models\MerchantProfile;
use App\Models\Offer;
use App\Services\Offers\OfferService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Offers on the customer's own requests (CU offers review, SRS §4.5). Only the current offers
 * cycle is listed: offers from before a reopen are final and cannot be selected.
 */
class ServiceRequestOfferController extends Controller
{
    public function index(IndexOfferRequest $request, int $serviceRequest): JsonResponse
    {
        $serviceRequest = $request->user()->serviceRequests()->findOrFail($serviceRequest);

        $offers = $serviceRequest->offers()
            ->visibleToCustomer()
            ->where('cycle', $serviceRequest->cycle)
            ->with(OfferService::DETAIL_RELATIONS)
            ->tap(fn (Builder $query) => $this->sort($query, $request->input('sort', 'newest')))
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 20));

        return $this->paginate($offers, resourceClass: OfferResource::class);
    }

    public function show(Request $request, int $offer): JsonResponse
    {
        $offer = Offer::visibleToCustomer()
            ->whereHas('serviceRequest', fn (Builder $query) => $query->where('customer_id', $request->user()->id))
            ->with([...OfferService::DETAIL_RELATIONS, 'serviceRequest'])
            ->findOrFail($offer);

        return $this->success(new OfferResource($offer));
    }

    private function sort(Builder $query, string $sort): void
    {
        match ($sort) {
            'lowest_price' => $query->orderBy('amount'),
            'highest_price' => $query->orderByDesc('amount'),
            'fastest' => $query->orderBy('execution_days'),
            'top_rated' => $query->orderByDesc(MerchantProfile::select('rating_avg')->whereColumn('merchant_profiles.user_id', 'offers.merchant_id')),
            default => $query->latest('created_at'),
        };
    }
}
