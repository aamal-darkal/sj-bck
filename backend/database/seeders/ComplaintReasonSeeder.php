<?php

namespace Database\Seeders;

use App\Models\ComplaintReason;
use Illuminate\Database\Seeder;

class ComplaintReasonSeeder extends Seeder
{
    /**
     * Add missing complaint reasons without touching existing rows.
     */
    public function run(): void
    {
        foreach (require database_path('seeders/data/complaint_reasons.php') as $label) {
            ComplaintReason::firstOrCreate(['label' => $label]);
        }
    }
}
