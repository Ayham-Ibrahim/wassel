<?php

use App\Models\AdminAuditLog;
use App\Models\Category;
use App\Models\CategoryFee;
use Database\Seeders\SystemSettingSeeder;

it('sets and then updates the fees of a category', function () {
    actingAsAdmin();
    $category = Category::factory()->create();

    $this->putJson("/api/admin/categories/{$category->id}/fee", ['offer_fee_points' => 2, 'selection_fee_points' => 20])
        ->assertOk()
        ->assertJsonPath('data.offer_fee_points', 2);
    $this->putJson("/api/admin/categories/{$category->id}/fee", ['offer_fee_points' => 3, 'selection_fee_points' => 25])->assertOk();

    expect(CategoryFee::sole()->only(['offer_fee_points', 'selection_fee_points']))->toBe(['offer_fee_points' => 3, 'selection_fee_points' => 25])
        ->and(AdminAuditLog::pluck('action')->all())->toBe(['category_fee.created', 'category_fee.updated']);
});

it('lists the default fees alongside the custom ones', function () {
    $this->seed(SystemSettingSeeder::class);
    actingAsAdmin();
    CategoryFee::factory()->create();

    $this->getJson('/api/admin/category-fees')
        ->assertOk()
        ->assertJsonPath('data.defaults.offer_fee_points', 0)
        ->assertJsonCount(1, 'data.fees');
});

it('removes a custom fee', function () {
    actingAsAdmin();
    $fee = CategoryFee::factory()->create();

    $this->deleteJson("/api/admin/categories/{$fee->category_id}/fee")->assertOk();

    expect(CategoryFee::count())->toBe(0);
});

it('validates the fee values', function () {
    actingAsAdmin();
    $category = Category::factory()->create();

    $this->putJson("/api/admin/categories/{$category->id}/fee", ['offer_fee_points' => -1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['offer_fee_points', 'selection_fee_points'], 'errors');
});
