<?php

use App\Models\Category;
use App\Models\ServiceRequest;
use App\Models\ServiceType;

it('creates a service type under a subcategory with price insights disabled by default', function () {
    actingAsAdmin();
    $sub = Category::factory()->sub()->create();

    $this->postJson('/api/admin/service-types', ['category_id' => $sub->id, 'name' => 'تركيب سخان'])
        ->assertCreated()
        ->assertJsonPath('data.show_price_insights', false)
        ->assertJsonPath('data.category.id', $sub->id);
});

it('rejects attaching a service type to a main category with 422', function () {
    actingAsAdmin();
    $main = Category::factory()->create();

    $this->postJson('/api/admin/service-types', ['category_id' => $main->id, 'name' => 'تركيب سخان'])
        ->assertJsonValidationErrors('category_id');
});

it('returns 409 when deleting a service type used by requests', function () {
    actingAsAdmin();
    $serviceType = ServiceType::factory()->create();
    ServiceRequest::factory()->for($serviceType)->create();

    $this->deleteJson("/api/admin/service-types/{$serviceType->id}")
        ->assertConflict()
        ->assertJsonPath('errors.code', 'service_type_in_use');
});

it('lets an admin deactivate a service type used by requests', function () {
    actingAsAdmin();
    $serviceType = ServiceType::factory()->create();
    ServiceRequest::factory()->for($serviceType)->create();

    $this->patchJson("/api/admin/service-types/{$serviceType->id}", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);
});

it('refuses to move a service type used by requests to another subcategory', function () {
    actingAsAdmin();
    $serviceType = ServiceType::factory()->create();
    ServiceRequest::factory()->for($serviceType)->create();
    $otherSub = Category::factory()->sub()->create();

    $this->patchJson("/api/admin/service-types/{$serviceType->id}", ['category_id' => $otherSub->id])
        ->assertJsonValidationErrors('category_id');
});
