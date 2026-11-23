<?php

namespace Database\Factories;

use App\Models\Interest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interest>
 */
class InterestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'short_name' => 'اهتمام '.fake()->unique()->numberBetween(1, 99999),
            'question_text' => 'هل تهتم بهذا النوع من الأنشطة؟',
            'is_active' => true,
        ];
    }
}
