<?php

namespace Database\Seeders;

use App\Models\ProviderIntegration;
use Illuminate\Database\Seeder;

class ProviderIntegrationSeeder extends Seeder
{
    /**
     * Add missing integrations with the Virtual Booking Provider and the booking config of each service.
     */
    public function run(): void
    {
        $providers = ProviderSeeder::profiles();
        $servicesData = require database_path('seeders/data/services.php');

        foreach (require database_path('seeders/data/providers.php') as $providerKey => $providerData) {
            if (! isset($providerData['integration'])) {
                continue;
            }

            $provider = $providers[$providerKey];

            ProviderIntegration::firstOrCreate(
                ['provider_id' => $provider->id],
                [
                    'base_url' => config('services.virtual_booking.url').'/providers/'.$providerData['integration'],
                    'status_path' => '/bookings/{reference}',
                    'status_method' => 'GET',
                    'cancel_path' => '/bookings/{reference}/cancel',
                    'cancel_method' => 'POST',
                    'auth_token' => 'vbp-demo-'.$providerData['integration'],
                ],
            );

            foreach ($servicesData[$providerKey] as [$serviceCode, , $serviceName]) {
                $service = $provider->services()->where('name', $serviceName)->first();

                $service?->bookingConfig()->firstOrCreate([], [
                    'create_path' => '/services/'.$serviceCode.'/bookings',
                    'http_method' => 'POST',
                    'request_schema' => [
                        'customer_name' => 'string',
                        'customer_email' => 'string',
                        'start_date' => 'date',
                        'end_date' => 'date',
                        'persons' => 'integer',
                    ],
                    'response_schema' => ['reference' => 'string', 'status' => 'string'],
                ]);
            }
        }
    }
}
