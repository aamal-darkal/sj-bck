<?php

namespace Database\Factories;

use App\Models\ComplaintReason;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComplaintReason>
 */
class ComplaintReasonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => fake()->randomElement(require database_path('seeders/data/complaint_reasons.php')),
        ];
    }
}
