<?php

use App\Enums\VerificationStatus;
use App\Models\MerchantProfile;
use App\Models\MerchantVerificationRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * @return array<string, mixed>
 */
function verificationDocuments(): array
{
    return [
        'commercial_register' => UploadedFile::fake()->create('register.pdf', 200, 'application/pdf'),
        'identity_documents' => [UploadedFile::fake()->image('id-front.jpg'), UploadedFile::fake()->image('id-back.jpg')],
    ];
}

it('submits the verification documents privately and marks the profile pending review', function () {
    Storage::fake('local');
    $profile = MerchantProfile::factory()->create();
    actingAsMerchant($profile->user);

    $this->post('/api/merchant/verification', verificationDocuments(), ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending_review')
        ->assertJsonCount(3, 'data.documents');

    $verificationRequest = MerchantVerificationRequest::sole();
    expect($profile->refresh()->verification_status)->toBe(VerificationStatus::PendingReview)
        ->and($verificationRequest->attachments->pluck('collection')->sort()->values()->all())->toBe(['commercial_register', 'identity', 'identity']);
    $verificationRequest->attachments->each(fn ($attachment) => Storage::disk('local')->assertExists($attachment->path));
});

it('refuses a second request while one is pending', function () {
    Storage::fake('local');
    actingAsMerchant(MerchantProfile::factory()->create()->user);

    $this->post('/api/merchant/verification', verificationDocuments(), ['Accept' => 'application/json'])->assertCreated();
    $this->post('/api/merchant/verification', verificationDocuments(), ['Accept' => 'application/json'])
        ->assertStatus(409)
        ->assertJsonPath('errors.code', 'verification_pending');
});

it('refuses a verified merchant', function () {
    actingAsMerchant(MerchantProfile::factory()->verified()->create()->user);

    $this->post('/api/merchant/verification', verificationDocuments(), ['Accept' => 'application/json'])
        ->assertStatus(409)
        ->assertJsonPath('errors.code', 'already_verified');
});

it('requires a business profile first', function () {
    actingAsMerchant();

    $this->post('/api/merchant/verification', verificationDocuments(), ['Accept' => 'application/json'])
        ->assertStatus(409)
        ->assertJsonPath('errors.code', 'profile_not_completed');
});

it('shows the verification status and whether the merchant can submit', function () {
    actingAsMerchant(MerchantProfile::factory()->create()->user);

    $this->getJson('/api/merchant/verification')
        ->assertOk()
        ->assertJsonPath('data.verification_status', 'not_verified')
        ->assertJsonPath('data.can_submit', true)
        ->assertJsonPath('data.latest_request', null);
});

it('keeps its own rate limit separate from top-up requests', function () {
    Storage::fake('local');
    actingAsMerchant(MerchantProfile::factory()->create()->user);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/merchant/top-ups', ['amount_paid' => 0]);
    }
    $this->postJson('/api/merchant/top-ups', ['amount_paid' => 0])->assertTooManyRequests();

    $this->post('/api/merchant/verification', verificationDocuments(), ['Accept' => 'application/json'])->assertCreated();
});
