<?php

use App\Models\Admin;
use App\Models\Category;
use App\Models\CategoryFee;
use App\Services\Fees\CategoryFeeResolver;
use App\Services\Settings\SettingService;
use Database\Seeders\SystemSettingSeeder;

beforeEach(function () {
    $this->seed(SystemSettingSeeder::class);
    $this->subcategory = Category::factory()->sub()->create();
});

it('prefers the subcategory fee over the main category fee', function () {
    CategoryFee::factory()->for($this->subcategory)->create(['offer_fee_points' => 3, 'selection_fee_points' => 30]);
    CategoryFee::factory()->for($this->subcategory->parent, 'category')->create(['offer_fee_points' => 9]);

    expect(app(CategoryFeeResolver::class)->feesFor($this->subcategory))
        ->toBe(['offer_fee_points' => 3, 'selection_fee_points' => 30]);
});

it('falls back to the main category fee when the subcategory has no active fee', function () {
    CategoryFee::factory()->for($this->subcategory)->inactive()->create(['offer_fee_points' => 3]);
    CategoryFee::factory()->for($this->subcategory->parent, 'category')->create(['offer_fee_points' => 9]);

    expect(app(CategoryFeeResolver::class)->offerFeeFor($this->subcategory))->toBe(9);
});

it('falls back to the default fees from settings', function () {
    app(SettingService::class)->update(Admin::factory()->create(), [
        'fees.default_offer_fee_points' => 4,
        'fees.default_selection_fee_points' => 40,
    ]);

    expect(app(CategoryFeeResolver::class)->feesFor($this->subcategory))
        ->toBe(['offer_fee_points' => 4, 'selection_fee_points' => 40]);
});
