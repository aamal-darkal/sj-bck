<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\ServiceTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceTemplate>
 */
class ServiceTemplateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'sub_category_id' => null,
            'requires_location' => true,
            'name' => 'قالب '.fake()->unique()->numberBetween(1, 99999),
            'description' => 'قالب خدمة تجريبي.',
        ];
    }
}
