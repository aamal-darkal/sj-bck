<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\PlanCommitment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanCommitment>
 */
class PlanCommitmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plan_id' => Plan::factory(),
            'service_id' => null,
            'kind' => 'other',
            'source' => 'manual',
            'start_at' => today()->addWeek()->setTime(9, 0),
            'end_at' => today()->addWeek()->setTime(10, 0),
            'title' => 'موعد',
        ];
    }
}
