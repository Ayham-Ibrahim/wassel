<?php

namespace App\Services\Verification;

use App\Enums\VerificationRequestStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Admin;
use App\Models\MerchantProfile;
use App\Models\MerchantVerificationRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PrivateFileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Merchant verification (SRS §2.3, §8.5): the merchant uploads the commercial register and identity
 * documents, an admin approves, rejects or asks for more information. Verification is optional:
 * unverified merchants can still submit offers (BR-04).
 */
class MerchantVerificationService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array<int, UploadedFile>  $identityDocuments
     *
     * @throws BusinessRuleException
     */
    public function submit(User $merchant, UploadedFile $commercialRegister, array $identityDocuments): MerchantVerificationRequest
    {
        $profile = $merchant->merchantProfile;

        if (! $profile) {
            throw new BusinessRuleException('يرجى استكمال الملف التجاري قبل طلب التوثيق', 'profile_not_completed');
        }

        if ($profile->isVerified()) {
            throw new BusinessRuleException('حسابك موثق مسبقاً', 'already_verified');
        }

        if ($profile->verificationRequests()->where('status', VerificationRequestStatus::PendingReview)->exists()) {
            throw new BusinessRuleException('لديك طلب توثيق قيد المراجعة', 'verification_pending');
        }

        $storedPaths = [];

        try {
            return DB::transaction(function () use ($profile, $commercialRegister, $identityDocuments, &$storedPaths): MerchantVerificationRequest {
                $verificationRequest = $profile->verificationRequests()->create();
                $directory = "verification/{$profile->id}/{$verificationRequest->id}";

                $storedPaths[] = PrivateFileStorage::attach($verificationRequest, $commercialRegister, $directory, MerchantVerificationRequest::COMMERCIAL_REGISTER);

                foreach (array_values($identityDocuments) as $index => $document) {
                    $storedPaths[] = PrivateFileStorage::attach($verificationRequest, $document, $directory, MerchantVerificationRequest::IDENTITY, $index);
                }

                $profile->forceFill(['verification_status' => VerificationStatus::PendingReview])->save();

                return $verificationRequest->refresh();
            });
        } catch (Throwable $exception) {
            PrivateFileStorage::delete($storedPaths);

            throw $exception;
        }
    }

    public function approve(Admin $admin, MerchantVerificationRequest $verificationRequest, ?string $notes = null): MerchantVerificationRequest
    {
        return $this->review($admin, $verificationRequest, VerificationRequestStatus::Approved, VerificationStatus::Verified, $notes, 'merchant_verification.approved');
    }

    public function reject(Admin $admin, MerchantVerificationRequest $verificationRequest, string $reason): MerchantVerificationRequest
    {
        return $this->review($admin, $verificationRequest, VerificationRequestStatus::Rejected, VerificationStatus::Rejected, $reason, 'merchant_verification.rejected');
    }

    public function requestMoreInformation(Admin $admin, MerchantVerificationRequest $verificationRequest, string $notes): MerchantVerificationRequest
    {
        return $this->review($admin, $verificationRequest, VerificationRequestStatus::AdditionalInfoRequired, VerificationStatus::AdditionalInfoRequired, $notes, 'merchant_verification.info_requested');
    }

    /**
     * @throws BusinessRuleException
     */
    private function review(Admin $admin, MerchantVerificationRequest $verificationRequest, VerificationRequestStatus $requestStatus, VerificationStatus $profileStatus, ?string $notes, string $action): MerchantVerificationRequest
    {
        return DB::transaction(function () use ($admin, $verificationRequest, $requestStatus, $profileStatus, $notes, $action): MerchantVerificationRequest {
            $locked = MerchantVerificationRequest::whereKey($verificationRequest->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPendingReview()) {
                throw new BusinessRuleException('تمت مراجعة طلب التوثيق مسبقاً', 'verification_already_reviewed', context: ['verification_status' => $locked->status->value]);
            }

            $locked->forceFill([
                'status' => $requestStatus,
                'review_notes' => $notes,
                'reviewed_by_admin_id' => $admin->id,
                'reviewed_at' => now(),
            ])->save();

            $profile = MerchantProfile::whereKey($locked->merchant_profile_id)->firstOrFail();
            $previousStatus = $profile->verification_status;
            $profile->forceFill([
                'verification_status' => $profileStatus,
                'verified_at' => $profileStatus === VerificationStatus::Verified ? now() : null,
            ])->save();

            $this->auditLogger->record($admin, $action, $locked,
                ['verification_status' => $previousStatus->value],
                ['verification_status' => $profileStatus->value, 'review_notes' => $notes],
            );

            return $locked;
        });
    }
}
