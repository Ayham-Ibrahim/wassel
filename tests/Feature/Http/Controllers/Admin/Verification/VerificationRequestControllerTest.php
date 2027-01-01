<?php

use App\Enums\VerificationStatus;
use App\Models\AdminAuditLog;
use App\Models\MerchantProfile;
use App\Models\MerchantVerificationRequest;

/**
 * A pending verification request whose profile is awaiting review.
 */
function pendingVerificationRequest(): MerchantVerificationRequest
{
    $profile = MerchantProfile::factory()->create(['verification_status' => VerificationStatus::PendingReview]);

    return MerchantVerificationRequest::factory()->for($profile)->create();
}

it('approves a request and verifies the merchant', function () {
    actingAsAdmin();
    $verificationRequest = pendingVerificationRequest();

    $this->postJson("/api/admin/verification-requests/{$verificationRequest->id}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved')
        ->assertJsonPath('data.merchant.verification_status', 'verified');

    $profile = $verificationRequest->merchantProfile->refresh();
    expect($profile->isVerified())->toBeTrue()
        ->and($profile->verified_at)->not->toBeNull()
        ->and(AdminAuditLog::where('action', 'merchant_verification.approved')->exists())->toBeTrue();
});

it('rejects a request with a reason', function () {
    actingAsAdmin();
    $verificationRequest = pendingVerificationRequest();

    $this->postJson("/api/admin/verification-requests/{$verificationRequest->id}/reject", ['reason' => 'الوثيقة منتهية'])
        ->assertOk()
        ->assertJsonPath('data.review_notes', 'الوثيقة منتهية');

    expect($verificationRequest->merchantProfile->refresh()->verification_status)->toBe(VerificationStatus::Rejected);
});

it('asks the merchant for more information', function () {
    actingAsAdmin();
    $verificationRequest = pendingVerificationRequest();

    $this->postJson("/api/admin/verification-requests/{$verificationRequest->id}/request-information", ['reason' => 'يرجى رفع الوجه الخلفي للهوية'])
        ->assertOk()
        ->assertJsonPath('data.status', 'additional_info_required');

    expect($verificationRequest->merchantProfile->refresh()->verification_status)->toBe(VerificationStatus::AdditionalInfoRequired);
});

it('never reviews a request twice', function () {
    actingAsAdmin();
    $verificationRequest = pendingVerificationRequest();

    $this->postJson("/api/admin/verification-requests/{$verificationRequest->id}/approve")->assertOk();
    $this->postJson("/api/admin/verification-requests/{$verificationRequest->id}/reject", ['reason' => 'خطأ'])
        ->assertStatus(409)
        ->assertJsonPath('errors.code', 'verification_already_reviewed');
});

it('lists requests filtered by status with merchant details', function () {
    actingAsAdmin();
    $pending = pendingVerificationRequest();
    MerchantVerificationRequest::factory()->create(['status' => 'rejected']);

    $this->getJson('/api/admin/verification-requests?status=pending_review')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$pending->id])
        ->assertJsonPath('data.0.merchant.user.phone', $pending->merchantProfile->user->phone);
});

it('forbids merchants from reviewing requests', function () {
    actingAsMerchant();

    $this->getJson('/api/admin/verification-requests')->assertForbidden();
});
