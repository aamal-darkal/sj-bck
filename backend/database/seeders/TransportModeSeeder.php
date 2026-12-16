<?php

namespace Database\Seeders;

use App\Models\TransportMode;
use Illuminate\Database\Seeder;

class TransportModeSeeder extends Seeder
{
    /**
     * Add missing transport modes without touching existing rows.
     */
    public function run(): void
    {
        foreach (require database_path('seeders/data/transport_modes.php') as $transportMode) {
            TransportMode::firstOrCreate(
                ['name' => $transportMode['name']],
                ['price_per_km' => $transportMode['price_per_km'], 'capacity' => $transportMode['capacity']],
            );
        }
    }
}
