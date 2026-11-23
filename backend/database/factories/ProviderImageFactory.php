<?php

namespace Database\Factories;

use App\Models\ProviderImage;
use App\Models\ProviderProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderImage>
 */
class ProviderImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider_id' => ProviderProfile::factory(),
            'path' => 'providers/'.fake()->unique()->slug(2).'.jpg',
            'sort_order' => 0,
        ];
    }
}
