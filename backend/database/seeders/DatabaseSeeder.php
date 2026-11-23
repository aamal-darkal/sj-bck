<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the reference data.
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
        ]);
    }
}
