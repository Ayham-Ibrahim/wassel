<?php

namespace App\Http\Controllers\Admin\Verification;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequests\ReasonRequest;
use App\Http\Requests\Verification\IndexVerificationRequest;
use App\Http\Requests\Verification\ReviewNotesRequest;
use App\Http\Resources\MerchantVerificationRequestResource;
use App\Models\MerchantVerificationRequest;
use App\Services\Verification\MerchantVerificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/**
 * Reviewing merchant verification documents (SRS §8.5).
 */
class VerificationRequestController extends Controller
{
    private const RELATIONS = ['merchantProfile.user', 'attachments', 'reviewedByAdmin'];

    public function __construct(private readonly MerchantVerificationService $verificationService) {}

    public function index(IndexVerificationRequest $request): JsonResponse
    {
        $verificationRequests = MerchantVerificationRequest::with(self::RELATIONS)
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->input('status')))
            ->latest('id')
            ->paginate($request->integer('per_page', 25));

        return $this->paginate($verificationRequests, resourceClass: MerchantVerificationRequestResource::class);
    }

    public function show(MerchantVerificationRequest $verificationRequest): JsonResponse
    {
        return $this->success(new MerchantVerificationRequestResource($verificationRequest->load(self::RELATIONS)));
    }

    public function approve(ReviewNotesRequest $request, MerchantVerificationRequest $verificationRequest): JsonResponse
    {
        $reviewed = $this->verificationService->approve($request->user(), $verificationRequest, $request->validated('notes'));

        return $this->success(new MerchantVerificationRequestResource($reviewed->load(self::RELATIONS)), 'تم توثيق التاجر');
    }

    public function reject(ReasonRequest $request, MerchantVerificationRequest $verificationRequest): JsonResponse
    {
        $reviewed = $this->verificationService->reject($request->user(), $verificationRequest, $request->validated('reason'));

        return $this->success(new MerchantVerificationRequestResource($reviewed->load(self::RELATIONS)), 'تم رفض طلب التوثيق');
    }

    public function requestInformation(ReasonRequest $request, MerchantVerificationRequest $verificationRequest): JsonResponse
    {
        $reviewed = $this->verificationService->requestMoreInformation($request->user(), $verificationRequest, $request->validated('reason'));

        return $this->success(new MerchantVerificationRequestResource($reviewed->load(self::RELATIONS)), 'تم طلب استكمال المعلومات من التاجر');
    }
}
