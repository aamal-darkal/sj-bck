<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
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
            'title' => 'رحلة إلى دمشق',
            'trip_type' => 'tourism',
            'start_date' => today()->addWeek()->toDateString(),
            'duration_days' => 3,
            'travellers' => 1,
            'budget' => null,
            'transport_mode_id' => null,
            'start_latitude' => null,
            'start_longitude' => null,
        ];
    }
}
