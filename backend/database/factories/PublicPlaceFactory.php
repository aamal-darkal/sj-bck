<?php

namespace Database\Factories;

use App\Models\Governorate;
use App\Models\PublicPlace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublicPlace>
 */
class PublicPlaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'governorate_id' => Governorate::factory(),
            'name' => 'مكان '.fake()->unique()->numberBetween(1, 99999),
            'description' => 'مكان سياحي عام.',
            'latitude' => fake()->randomFloat(7, 33, 36),
            'longitude' => fake()->randomFloat(7, 36, 38),
            'is_always_open' => true,
            'estimated_duration_minutes' => fake()->randomElement([45, 60, 90, 120]),
            'activity_level' => 'normal',
            'entry_price' => fake()->randomElement([0, 2, 5]),
            'is_outdoor' => fake()->boolean(),
        ];
    }
}
