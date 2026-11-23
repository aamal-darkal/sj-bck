<?php

namespace Database\Seeders;

use App\Models\Governorate;
use Illuminate\Database\Seeder;

class GovernorateSeeder extends Seeder
{
    /**
     * Add missing governorates without touching existing rows.
     */
    public function run(): void
    {
        foreach (require database_path('seeders/data/governorates.php') as $governorate) {
            Governorate::firstOrCreate(
                ['name' => $governorate['name']],
                ['latitude' => $governorate['latitude'], 'longitude' => $governorate['longitude']],
            );
        }
    }
}
