<?php

namespace Database\Factories;

use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\ServiceTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'template_id' => ServiceTemplate::factory(),
            'provider_id' => fn (array $attributes) => ProviderProfile::factory()->state([
                'main_category_id' => ServiceTemplate::findOrFail($attributes['template_id'])->category_id,
            ]),
            'name' => 'خدمة '.fake()->unique()->numberBetween(1, 99999),
            'price' => fake()->numberBetween(10, 200),
            'pricing_unit' => 'fixed',
            'is_visible' => true,
        ];
    }
}
