<?php

namespace Database\Factories;

use App\Models\PlaceImage;
use App\Models\PublicPlace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlaceImage>
 */
class PlaceImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'place_id' => PublicPlace::factory(),
            'path' => 'places/'.fake()->unique()->slug(2).'/1.jpg',
            'author' => fake()->name(),
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:'.fake()->unique()->slug(2).'.jpg',
            'sort_order' => 0,
        ];
    }
}
