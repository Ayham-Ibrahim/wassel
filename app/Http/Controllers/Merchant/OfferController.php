<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Offers\IndexOfferRequest;
use App\Http\Requests\Offers\StoreOfferRequest;
use App\Http\Requests\Offers\UpdateOfferRequest;
use App\Http\Resources\OfferResource;
use App\Models\Offer;
use App\Models\ServiceRequest;
use App\Services\Offers\OfferService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The merchant's offers: submit on an open request, follow statuses, edit or withdraw while pending.
 */
class OfferController extends Controller
{
    private const RELATIONS = ['serviceRequest.category', 'serviceRequest.city', 'attachments'];

    public function __construct(private readonly OfferService $offerService) {}

    public function index(IndexOfferRequest $request): JsonResponse
    {
        $offers = $request->user()->offers()
            ->with(self::RELATIONS)
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->input('status')))
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return $this->paginate($offers, resourceClass: OfferResource::class);
    }

    public function show(Request $request, int $offer): JsonResponse
    {
        $offer = $request->user()->offers()->with(self::RELATIONS)->findOrFail($offer);

        return $this->success(new OfferResource($offer));
    }

    public function store(StoreOfferRequest $request, int $serviceRequest): JsonResponse
    {
        $serviceRequest = ServiceRequest::visible()->findOrFail($serviceRequest);

        $offer = $this->offerService->submit(
            $request->user(),
            $serviceRequest,
            $request->safe()->except('attachments'),
            $request->file('attachments', []),
        );

        return $this->success(new OfferResource($offer->load(self::RELATIONS)), 'تم تقديم العرض بنجاح', 201);
    }

    public function update(UpdateOfferRequest $request, int $offer): JsonResponse
    {
        $offer = $this->offerService->update($this->ownOffer($request, $offer), $request->validated());

        return $this->success(new OfferResource($offer->load(self::RELATIONS)), 'تم تعديل العرض بنجاح');
    }

    public function withdraw(Request $request, int $offer): JsonResponse
    {
        $offer = $this->offerService->withdraw($this->ownOffer($request, $offer));

        return $this->success(new OfferResource($offer->load(self::RELATIONS)), 'تم سحب العرض');
    }

    private function ownOffer(Request $request, int $offer): Offer
    {
        return $request->user()->offers()->findOrFail($offer);
    }
}
