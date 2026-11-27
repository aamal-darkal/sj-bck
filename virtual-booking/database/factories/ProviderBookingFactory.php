<?php

namespace Database\Factories;

use App\Models\ProviderBooking;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProviderBooking>
 */
class ProviderBookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => ProviderBooking::newReference(),
            'provider_code' => 'beit-alward',
            'service_code' => 'double-room',
            'idempotency_key' => (string) Str::uuid(),
            'customer_name' => 'سائح تجريبي',
            'customer_email' => 'tourist@example.com',
            'start_date' => today()->addDays(10),
            'end_date' => today()->addDays(12),
            'persons' => 2,
            'status' => 'pending',
        ];
    }
}
