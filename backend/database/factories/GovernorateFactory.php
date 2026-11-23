<?php

namespace Database\Factories;

use App\Models\Governorate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Governorate>
 */
class GovernorateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'محافظة '.fake()->unique()->numberBetween(1, 99999),
            'latitude' => fake()->randomFloat(7, 33, 36),
            'longitude' => fake()->randomFloat(7, 36, 38),
        ];
    }
}
