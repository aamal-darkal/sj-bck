<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $names = require database_path('seeders/data/names.php');

        return [
            'name' => fake()->randomElement($names['first'])[0].' '.fake()->randomElement($names['last'])[0],
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function tourist(): static
    {
        return $this->state(['role' => 'tourist']);
    }

    public function provider(): static
    {
        return $this->state(['role' => 'provider']);
    }

    public function admin(): static
    {
        return $this->state(['role' => 'admin']);
    }

    /**
     * The main admin, who alone may promote tourists and remove admins.
     */
    public function mainAdmin(): static
    {
        return $this->state(['role' => 'admin', 'is_main_admin' => true]);
    }
}
