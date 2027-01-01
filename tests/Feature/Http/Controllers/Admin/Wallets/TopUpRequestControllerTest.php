<?php

use App\Enums\TopUpStatus;
use App\Enums\WalletTransactionType;
use App\Models\AdminAuditLog;
use App\Models\TopUpRequest;
use App\Models\User;
use App\Services\TopUps\TopUpService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('approves a top-up and credits the points the admin entered', function () {
    $admin = actingAsAdmin();
    $topUp = TopUpRequest::factory()->create(['amount_paid' => 50000]);

    $this->postJson("/api/admin/top-ups/{$topUp->id}/approve", ['points_credited' => 45, 'admin_notes' => 'تم التحقق'])
        ->assertOk()
        ->assertJsonPath('data.status', 'approved')
        ->assertJsonPath('data.points_credited', 45)
        ->assertJsonPath('data.reviewed_by.id', $admin->id);

    $wallet = $topUp->merchant->wallet;
    expect($wallet->balance)->toBe(45)
        ->and($wallet->transactions()->sole()->type)->toBe(WalletTransactionType::TopUp)
        ->and(AdminAuditLog::where('action', 'top_up.approved')->exists())->toBeTrue();
});

it('never reviews a top-up twice', function () {
    actingAsAdmin();
    $topUp = TopUpRequest::factory()->create();

    $this->postJson("/api/admin/top-ups/{$topUp->id}/approve", ['points_credited' => 10])->assertOk();
    $this->postJson("/api/admin/top-ups/{$topUp->id}/approve", ['points_credited' => 10])
        ->assertStatus(409)
        ->assertJsonPath('errors.code', 'top_up_already_reviewed');
    $this->postJson("/api/admin/top-ups/{$topUp->id}/reject", ['reason' => 'مكرر'])->assertStatus(409);

    expect($topUp->merchant->wallet->balance)->toBe(10);
});

it('rejects a top-up with a reason and credits nothing', function () {
    actingAsAdmin();
    $topUp = TopUpRequest::factory()->create();

    $this->postJson("/api/admin/top-ups/{$topUp->id}/reject", ['reason' => 'الإيصال غير واضح'])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected')
        ->assertJsonPath('data.rejection_reason', 'الإيصال غير واضح');

    expect($topUp->refresh()->status)->toBe(TopUpStatus::Rejected)
        ->and($topUp->merchant->wallet)->toBeNull();
});

it('lists pending top-ups with a download link for the proof', function () {
    Storage::fake('local');
    $merchant = User::factory()->merchant()->create();
    app(TopUpService::class)->submit($merchant, ['amount_paid' => 1000], UploadedFile::fake()->image('proof.jpg'));
    TopUpRequest::factory()->create(['status' => TopUpStatus::Rejected]);
    actingAsAdmin();

    $this->getJson('/api/admin/top-ups?status=pending_review')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.merchant.phone', $merchant->phone)
        ->assertJsonPath('data.0.payment_proof.0.download_url', fn (string $url) => str_contains($url, '/api/admin/attachments/'));
});

it('lets only admins download private files', function () {
    Storage::fake('local');
    $merchant = User::factory()->merchant()->create();
    $topUp = app(TopUpService::class)->submit($merchant, ['amount_paid' => 1000], UploadedFile::fake()->image('proof.jpg'));
    $attachment = $topUp->attachments()->sole();

    actingAsMerchant($merchant);
    $this->getJson("/api/admin/attachments/{$attachment->id}/download")->assertForbidden();

    actingAsAdmin();
    $this->get("/api/admin/attachments/{$attachment->id}/download")->assertOk()->assertDownload('proof.jpg');
});
