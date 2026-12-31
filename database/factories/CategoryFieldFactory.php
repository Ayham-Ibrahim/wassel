<?php

namespace Database\Factories;

use App\Enums\CategoryFieldType;
use App\Models\Category;
use App\Models\CategoryField;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CategoryField>
 */
class CategoryFieldFactory extends Factory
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
            'service_type_id' => null,
            'key' => fake()->unique()->lexify('field_????'),
            'label' => fake()->words(2, true),
            'type' => CategoryFieldType::Text,
            'options' => null,
            'is_required' => false,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    /**
     * @param  array<int, string>  $choices
     */
    public function select(array $choices = ['خيار 1', 'خيار 2']): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => CategoryFieldType::Select,
            'options' => $choices,
        ]);
    }

    public function required(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_required' => true,
        ]);
    }
}
