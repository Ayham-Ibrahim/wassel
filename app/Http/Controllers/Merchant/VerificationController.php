<?php

namespace App\Http\Controllers\Merchant;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Verification\StoreVerificationRequest;
use App\Http\Resources\MerchantVerificationRequestResource;
use App\Services\Verification\MerchantVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The merchant's verification status and document submission (SRS §2.3).
 */
class VerificationController extends Controller
{
    public function __construct(private readonly MerchantVerificationService $verificationService) {}

    public function show(Request $request): JsonResponse
    {
        $profile = $request->user()->merchantProfile()->with('latestVerificationRequest.attachments')->first();
        $status = $profile?->verification_status ?? VerificationStatus::NotVerified;

        return $this->success([
            'verification_status' => $status->value,
            'verification_status_label' => $status->label(),
            'verified_at' => $profile?->verified_at?->toIso8601String(),
            'can_submit' => $profile !== null && in_array($status, [VerificationStatus::NotVerified, VerificationStatus::Rejected, VerificationStatus::AdditionalInfoRequired], true),
            'latest_request' => $profile?->latestVerificationRequest ? new MerchantVerificationRequestResource($profile->latestVerificationRequest) : null,
        ]);
    }

    public function store(StoreVerificationRequest $request): JsonResponse
    {
        $verificationRequest = $this->verificationService->submit(
            $request->user(),
            $request->file('commercial_register'),
            $request->file('identity_documents'),
        );

        return $this->success(new MerchantVerificationRequestResource($verificationRequest->load('attachments')), 'تم إرسال طلب التوثيق، وسيتم مراجعته من الإدارة', 201);
    }
}
