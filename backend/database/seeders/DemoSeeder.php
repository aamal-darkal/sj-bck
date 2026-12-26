<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    use RefusesProduction, WithoutModelEvents;

    /**
     * Sample accounts and activity for development and demos, on top of the reference data.
     */
    public function run(): void
    {
        $this->refuseProduction();

        $this->call([
            ProviderSeeder::class,
            ProviderImageSeeder::class,
            ServiceSeeder::class,
            ServicePeriodSeeder::class,
            ProviderIntegrationSeeder::class,
            TouristSeeder::class,
            PlanSeeder::class,
            GroupTripSeeder::class,
            GroupTripImageSeeder::class,
            BookingSeeder::class,
            RatingSeeder::class,
            ComplaintSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}
