<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\TopUps\IndexTopUpRequest;
use App\Http\Requests\TopUps\StoreTopUpRequest;
use App\Http\Resources\TopUpRequestResource;
use App\Services\TopUps\TopUpService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The merchant's ShamCash top-up requests (SRS §6.10).
 */
class TopUpRequestController extends Controller
{
    public function __construct(private readonly TopUpService $topUpService) {}

    public function index(IndexTopUpRequest $request): JsonResponse
    {
        $topUps = $request->user()->topUpRequests()
            ->with('attachments')
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->input('status')))
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return $this->paginate($topUps, resourceClass: TopUpRequestResource::class);
    }

    public function store(StoreTopUpRequest $request): JsonResponse
    {
        $topUp = $this->topUpService->submit($request->user(), $request->safe()->except('payment_proof'), $request->file('payment_proof'));

        return $this->success(new TopUpRequestResource($topUp->load('attachments')), 'تم إرسال طلب الشحن، وسيتم مراجعته من الإدارة', 201);
    }

    public function show(Request $request, int $topUp): JsonResponse
    {
        return $this->success(new TopUpRequestResource($request->user()->topUpRequests()->with('attachments')->findOrFail($topUp)));
    }
}
