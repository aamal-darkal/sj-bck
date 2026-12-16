<?php

namespace Database\Seeders;

use App\Models\ProviderIntegration;
use Illuminate\Database\Seeder;

class ProviderIntegrationSeeder extends Seeder
{
    /**
     * Demo booking fields by template code: what a provider of that kind might ask the tourist for when booking.
     *
     * @var array<string, array<int, array<string, mixed>>>
     */
    private const BOOKING_FIELDS = [
        'hotel_room' => [
            ['key' => 'bed_preference', 'label' => 'تفضيل الأسرّة', 'type' => 'select', 'required' => false, 'options' => ['سرير مزدوج', 'سريران منفصلان']],
            ['key' => 'special_requests', 'label' => 'طلبات خاصة', 'type' => 'text', 'required' => false],
        ],
        'restaurant_meal' => [
            ['key' => 'seating', 'label' => 'مكان الجلوس', 'type' => 'select', 'required' => true, 'options' => ['داخلي', 'خارجي']],
        ],
        'checkup' => [
            ['key' => 'visit_reason', 'label' => 'سبب الزيارة', 'type' => 'text', 'required' => true],
            ['key' => 'first_visit', 'label' => 'زيارة أولى', 'type' => 'boolean', 'required' => true],
        ],
        'language_course' => [
            ['key' => 'current_level', 'label' => 'المستوى الحالي', 'type' => 'select', 'required' => true, 'options' => ['مبتدئ', 'متوسط', 'متقدم']],
        ],
    ];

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

            foreach ($servicesData[$providerKey] as [$serviceCode, $templateCode, $serviceName]) {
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
                    'booking_fields' => self::BOOKING_FIELDS[$templateCode] ?? [],
                ]);
            }
        }
    }
}
