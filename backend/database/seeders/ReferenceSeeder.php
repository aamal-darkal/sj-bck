<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ReferenceSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * What the platform needs to run, including the main admin. Existing rows are never overwritten.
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
            AdminSeeder::class,
        ]);
    }
}
