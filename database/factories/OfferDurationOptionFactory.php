<?php

namespace Database\Factories;

use App\Models\OfferDurationOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfferDurationOption>
 */
class OfferDurationOptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hours = fake()->unique()->numberBetween(1, 720);

        return [
            'label' => "{$hours} ساعة",
            'hours' => $hours,
            'sort_order' => 0,
            'is_default' => false,
            'is_active' => true,
        ];
    }
}
