<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderProfile>
 */
class ProviderProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->provider(),
            'main_category_id' => Category::factory(),
            'business_name' => 'مزوّد '.fake()->unique()->numberBetween(1, 99999),
            'description' => 'مزوّد خدمة تجريبي.',
            'latitude' => fake()->randomFloat(7, 33, 36),
            'longitude' => fake()->randomFloat(7, 36, 38),
            'account_status' => 'approved',
        ];
    }

    public function pending(): static
    {
        return $this->state(['account_status' => 'pending']);
    }

    public function rejected(): static
    {
        return $this->state(['account_status' => 'rejected', 'review_note' => 'الوثائق المرفقة غير مكتملة.']);
    }
}
