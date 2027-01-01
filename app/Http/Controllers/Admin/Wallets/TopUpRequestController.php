<?php

namespace App\Http\Controllers\Admin\Wallets;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequests\ReasonRequest;
use App\Http\Requests\TopUps\ApproveTopUpRequest;
use App\Http\Requests\TopUps\IndexTopUpRequest;
use App\Http\Resources\TopUpRequestResource;
use App\Models\TopUpRequest;
use App\Services\TopUps\TopUpService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/**
 * Reviewing ShamCash top-ups (SRS §8.13): approve with the points to credit, or reject with a reason.
 */
class TopUpRequestController extends Controller
{
    private const RELATIONS = ['merchant.merchantProfile', 'attachments', 'reviewedByAdmin'];

    public function __construct(private readonly TopUpService $topUpService) {}

    public function index(IndexTopUpRequest $request): JsonResponse
    {
        $topUps = TopUpRequest::with(self::RELATIONS)
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->input('status')))
            ->when($request->filled('merchant_id'), fn (Builder $query) => $query->where('merchant_id', $request->integer('merchant_id')))
            ->when($request->filled('from'), fn (Builder $query) => $query->where('created_at', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn (Builder $query) => $query->where('created_at', '<=', $request->date('to')->endOfDay()))
            ->latest('id')
            ->paginate($request->integer('per_page', 25));

        return $this->paginate($topUps, resourceClass: TopUpRequestResource::class);
    }

    public function show(TopUpRequest $topUpRequest): JsonResponse
    {
        return $this->success(new TopUpRequestResource($topUpRequest->load(self::RELATIONS)));
    }

    public function approve(ApproveTopUpRequest $request, TopUpRequest $topUpRequest): JsonResponse
    {
        $topUp = $this->topUpService->approve($request->user(), $topUpRequest, $request->integer('points_credited'), $request->validated('admin_notes'));

        return $this->success(new TopUpRequestResource($topUp->load(self::RELATIONS)), 'تم قبول طلب الشحن وإضافة النقاط إلى رصيد التاجر');
    }

    public function reject(ReasonRequest $request, TopUpRequest $topUpRequest): JsonResponse
    {
        $topUp = $this->topUpService->reject($request->user(), $topUpRequest, $request->validated('reason'));

        return $this->success(new TopUpRequestResource($topUp->load(self::RELATIONS)), 'تم رفض طلب الشحن');
    }
}
