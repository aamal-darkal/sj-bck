<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the reference data everywhere and the demo data only in local and testing environments.
     */
    public function run(): void
    {
        $this->call([
            GovernorateSeeder::class,
            InterestSeeder::class,
            CategorySeeder::class,
            ServiceTemplateSeeder::class,
            TransportModeSeeder::class,
            ComplaintReasonSeeder::class,
            PublicPlaceSeeder::class,
            ImageSeeder::class,
        ]);

        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $this->call([
            AdminSeeder::class,
            ProviderSeeder::class,
            ServiceSeeder::class,
            ServicePeriodSeeder::class,
            ProviderIntegrationSeeder::class,
            TouristSeeder::class,
            GroupTripSeeder::class,
            BookingSeeder::class,
            RatingSeeder::class,
            ComplaintSeeder::class,
        ]);
    }
}
