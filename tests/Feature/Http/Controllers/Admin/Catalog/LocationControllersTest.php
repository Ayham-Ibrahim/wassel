<?php

use App\Models\Area;
use App\Models\City;
use App\Models\MerchantProfile;

it('creates a city', function () {
    actingAsAdmin();

    $this->postJson('/api/admin/cities', ['name' => 'دمشق'])->assertCreated()->assertJsonPath('data.name', 'دمشق');
});

it('returns 409 when deleting a city that has areas', function () {
    actingAsAdmin();
    $area = Area::factory()->create();

    $this->deleteJson("/api/admin/cities/{$area->city_id}")
        ->assertConflict()
        ->assertJsonPath('errors.code', 'city_in_use');
});

it('requires a unique area name within the same city only', function () {
    actingAsAdmin();
    $area = Area::factory()->create(['name' => 'المزة']);
    $otherCity = City::factory()->create();

    $this->postJson('/api/admin/areas', ['city_id' => $area->city_id, 'name' => 'المزة'])->assertJsonValidationErrors('name');
    $this->postJson('/api/admin/areas', ['city_id' => $otherCity->id, 'name' => 'المزة'])->assertCreated();
});

it('returns 409 when deleting an area used by a merchant', function () {
    actingAsAdmin();
    $merchant = MerchantProfile::factory()->create();

    $this->deleteJson("/api/admin/areas/{$merchant->area_id}")->assertConflict();
});

it('deletes an unused area', function () {
    actingAsAdmin();
    $area = Area::factory()->create();

    $this->deleteJson("/api/admin/areas/{$area->id}")->assertOk();

    $this->assertModelMissing($area);
});
