<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\CategoryFee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CategoryFee>
 */
class CategoryFeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'offer_fee_points' => fake()->numberBetween(1, 20),
            'selection_fee_points' => fake()->numberBetween(10, 100),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
