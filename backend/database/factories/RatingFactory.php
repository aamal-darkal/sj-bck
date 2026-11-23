<?php

namespace Database\Factories;

use App\Models\PublicPlace;
use App\Models\Rating;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rating>
 */
class RatingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->tourist(),
            'place_id' => PublicPlace::factory(),
            'service_id' => null,
            'stars' => fake()->numberBetween(1, 5),
            'comment' => null,
        ];
    }

    public function forPlace(PublicPlace $place): static
    {
        return $this->state(['place_id' => $place->id, 'service_id' => null]);
    }

    public function forService(Service $service): static
    {
        return $this->state(['place_id' => null, 'service_id' => $service->id]);
    }
}
