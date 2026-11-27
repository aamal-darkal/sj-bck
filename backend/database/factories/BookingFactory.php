<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->tourist(),
            'service_id' => Service::factory(),
            'start_date' => today()->addDays(20),
            'end_date' => today()->addDays(20),
            'persons' => 1,
            'quoted_price' => fake()->numberBetween(20, 500),
            'status' => 'sending',
            'attempt_count' => 1,
        ];
    }

    /**
     * Set a status with the reference, polling and error values that are consistent with it.
     */
    public function withStatus(string $status): static
    {
        return $this->state(fn (): array => [
            'status' => $status,
            'external_reference' => in_array($status, ['sending', 'failed'], true) ? null : 'VBP-'.fake()->unique()->numerify('######'),
            'attempt_count' => $status === 'failed' ? 4 : 1,
            'next_poll_at' => in_array($status, ['pending', 'cancel_requested'], true) ? now()->addMinutes(5) : null,
            'last_error' => $status === 'failed' ? 'Connection timed out after 10000 milliseconds' : null,
        ]);
    }
}
