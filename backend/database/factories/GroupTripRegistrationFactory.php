<?php

namespace Database\Factories;

use App\Models\GroupTrip;
use App\Models\GroupTripRegistration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupTripRegistration>
 */
class GroupTripRegistrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_id' => GroupTrip::factory(),
            'user_id' => User::factory()->tourist(),
            'persons' => fake()->numberBetween(1, 3),
            'price_per_person' => fn (array $attributes): string => GroupTrip::findOrFail($attributes['trip_id'])->price,
            'status' => 'registered',
        ];
    }

    public function cancelled(): static
    {
        return $this->state(['status' => 'cancelled']);
    }
}
