<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServicePeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServicePeriod>
 */
class ServicePeriodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'kind' => 'commitment',
            'day_of_week' => 1,
            'start_date' => null,
            'end_date' => null,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'note' => null,
        ];
    }
}
