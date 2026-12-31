<?php

namespace Database\Factories;

use App\Enums\ServiceRequestStatus;
use App\Models\Area;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceRequest>
 */
class ServiceRequestFactory extends Factory
{
    /**
     * Define the model's default state (a draft request with consistent category and location).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => User::factory()->customer(),
            'service_type_id' => ServiceType::factory(),
            'category_id' => fn (array $attributes) => ServiceType::find($attributes['service_type_id'])->category_id,
            'main_category_id' => fn (array $attributes) => ServiceType::find($attributes['service_type_id'])->category->parent_id,
            'area_id' => Area::factory(),
            'city_id' => fn (array $attributes) => Area::find($attributes['area_id'])->city_id,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'is_urgent' => false,
            'offer_duration_hours' => 48,
        ];
    }

    /**
     * A request that is live and accepting offers.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ServiceRequestStatus::ReceivingOffers,
            'published_at' => now(),
            'offers_deadline_at' => now()->addHours($attributes['offer_duration_hours']),
        ]);
    }

    /**
     * A request whose offer window has closed.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ServiceRequestStatus::Expired,
            'published_at' => now()->subHours($attributes['offer_duration_hours'] + 1),
            'offers_deadline_at' => now()->subHour(),
        ]);
    }

    public function urgent(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_urgent' => true,
        ]);
    }
}
