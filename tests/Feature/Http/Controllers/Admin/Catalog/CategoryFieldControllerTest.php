<?php

use App\Models\Category;
use App\Models\ServiceType;

it('creates a select field with its options', function () {
    actingAsAdmin();
    $sub = Category::factory()->sub()->create();

    $this->postJson('/api/admin/category-fields', [
        'category_id' => $sub->id,
        'key' => 'rooms_count',
        'label' => 'عدد الغرف',
        'type' => 'select',
        'options' => ['1', '2', '3+'],
        'is_required' => true,
    ])
        ->assertCreated()
        ->assertJsonPath('data.options', ['1', '2', '3+'])
        ->assertJsonPath('data.is_required', true);
});

it('requires options for choice fields with 422', function (string $type) {
    actingAsAdmin();
    $sub = Category::factory()->sub()->create();

    $this->postJson('/api/admin/category-fields', [
        'category_id' => $sub->id, 'key' => 'choice', 'label' => 'اختيار', 'type' => $type,
    ])->assertJsonValidationErrors('options');
})->with(['select', 'multi_select']);

it('rejects a key that is not lowercase snake case with 422', function () {
    actingAsAdmin();
    $sub = Category::factory()->sub()->create();

    $this->postJson('/api/admin/category-fields', [
        'category_id' => $sub->id, 'key' => 'Rooms Count', 'label' => 'عدد الغرف', 'type' => 'number',
    ])->assertJsonValidationErrors('key');
});

it('rejects a service type from another branch of the tree with 422', function () {
    actingAsAdmin();
    $sub = Category::factory()->sub()->create();
    $foreignType = ServiceType::factory()->create();

    $this->postJson('/api/admin/category-fields', [
        'category_id' => $sub->id, 'service_type_id' => $foreignType->id, 'key' => 'area_size', 'label' => 'المساحة', 'type' => 'number',
    ])->assertJsonValidationErrors('service_type_id');
});

it('accepts a service type of a subcategory when the field belongs to its main category', function () {
    actingAsAdmin();
    $serviceType = ServiceType::factory()->create();

    $this->postJson('/api/admin/category-fields', [
        'category_id' => $serviceType->category->parent_id,
        'service_type_id' => $serviceType->id,
        'key' => 'area_size',
        'label' => 'المساحة',
        'type' => 'number',
        'validation_rules' => ['min' => 1, 'max' => 1000],
    ])->assertCreated()->assertJsonPath('data.validation_rules', ['min' => 1, 'max' => 1000]);
});
