<?php

use App\Models\OfferDurationOption;

it('keeps a single default when a new default option is created', function () {
    actingAsAdmin();
    $previousDefault = OfferDurationOption::factory()->create(['is_default' => true]);

    $this->postJson('/api/admin/offer-duration-options', ['label' => '72 ساعة', 'hours' => 72, 'is_default' => true])
        ->assertCreated()
        ->assertJsonPath('data.is_default', true);

    expect($previousDefault->fresh()->is_default)->toBeFalse()
        ->and(OfferDurationOption::where('is_default', true)->count())->toBe(1);
});

it('rejects a duration longer than 30 days with 422', function () {
    actingAsAdmin();

    $this->postJson('/api/admin/offer-duration-options', ['label' => 'شهرين', 'hours' => 1440])
        ->assertJsonValidationErrors('hours');
});
