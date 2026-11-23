<?php

namespace Database\Factories;

use App\Models\GroupTrip;
use App\Models\ProviderProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupTrip>
 */
class GroupTripFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider_id' => ProviderProfile::factory(),
            'title' => 'رحلة '.fake()->unique()->numberBetween(1, 99999),
            'program' => 'برنامج رحلة تجريبي.',
            'start_date' => today()->addDays(10),
            'end_date' => today()->addDays(11),
            'price' => fake()->numberBetween(25, 120),
            'capacity' => 20,
            'status' => 'open',
        ];
    }
}
