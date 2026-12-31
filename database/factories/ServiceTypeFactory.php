<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\ServiceType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceType>
 */
class ServiceTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory()->sub(),
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'sort_order' => 0,
            'is_active' => true,
            'show_price_insights' => false,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
