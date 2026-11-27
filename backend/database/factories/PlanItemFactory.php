<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\PublicPlace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanItem>
 */
class PlanItemFactory extends Factory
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
            'day_no' => 1,
            'end_day_no' => null,
            'sort_order' => 0,
            'item_type' => 'place',
            'place_id' => PublicPlace::factory(),
            'service_id' => null,
            'start_time' => '10:00',
            'end_time' => '11:00',
        ];
    }
}
