<?php

use App\Models\Category;

it('separates main categories from subcategories', function () {
    $main = Category::factory()->create();
    $sub = Category::factory()->sub($main)->create();

    expect(Category::main()->pluck('id')->all())->toBe([$main->id])
        ->and(Category::sub()->pluck('id')->all())->toBe([$sub->id])
        ->and($main->children->pluck('id')->all())->toBe([$sub->id]);
});

it('returns only active categories in display order', function () {
    $second = Category::factory()->create(['sort_order' => 2]);
    $first = Category::factory()->create(['sort_order' => 1]);
    Category::factory()->inactive()->create(['sort_order' => 0]);

    expect(Category::active()->ordered()->pluck('id')->all())->toBe([$first->id, $second->id]);
});
