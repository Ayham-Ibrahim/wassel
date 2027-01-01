<?php

use App\Models\TopUpRequest;
use App\Services\TopUps\TopUpService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('submits a top-up request with a private payment proof', function () {
    Storage::fake('local');
    actingAsMerchant();

    $response = $this->post('/api/merchant/top-ups', [
        'amount_paid' => 50000,
        'payment_reference' => 'SC-1234',
        'payment_proof' => UploadedFile::fake()->image('proof.jpg'),
    ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending_review')
        ->assertJsonPath('data.points_credited', null);

    $topUp = TopUpRequest::sole();
    expect($response->json('data.reference_no'))->toStartWith('TOP-')
        ->and($response->json('data.payment_proof.0'))->not->toHaveKey('download_url');
    Storage::disk('local')->assertExists($topUp->attachments->first()->path);
});

it('requires a payment proof', function () {
    actingAsMerchant();

    $this->postJson('/api/merchant/top-ups', ['amount_paid' => 50000])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['payment_proof'], 'errors');
});

it('limits the number of pending top-up requests', function () {
    $merchant = actingAsMerchant();
    TopUpRequest::factory()->forMerchant($merchant)->count(TopUpService::MAX_PENDING_PER_MERCHANT)->create();

    $this->post('/api/merchant/top-ups', [
        'amount_paid' => 50000,
        'payment_proof' => UploadedFile::fake()->image('proof.jpg'),
    ], ['Accept' => 'application/json'])
        ->assertStatus(409)
        ->assertJsonPath('errors.code', 'too_many_pending_top_ups');
});

it('shows only the merchant\'s own top-up requests', function () {
    $merchant = actingAsMerchant();
    $own = TopUpRequest::factory()->forMerchant($merchant)->create();
    $other = TopUpRequest::factory()->create();

    $this->getJson('/api/merchant/top-ups')->assertOk()->assertJsonPath('data.*.id', [$own->id]);
    $this->getJson("/api/merchant/top-ups/{$other->id}")->assertNotFound();
});
