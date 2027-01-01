<?php

use App\Models\Offer;

it('lists offers filtered by merchant', function () {
    actingAsAdmin();
    $offer = Offer::factory()->create();
    Offer::factory()->create();

    $this->getJson("/api/admin/offers?merchant_id={$offer->merchant_id}")
        ->assertOk()
        ->assertJsonPath('data.*.id', [$offer->id]);
});

it('shows the merchant contact details and the fee to admins', function () {
    actingAsAdmin();
    $offer = Offer::factory()->create(['fee_points' => 5]);

    $this->getJson("/api/admin/offers/{$offer->id}")
        ->assertOk()
        ->assertJsonPath('data.merchant.phone', $offer->merchant->phone)
        ->assertJsonPath('data.fee_points', 5);
});
