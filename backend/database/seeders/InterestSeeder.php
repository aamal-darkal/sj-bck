<?php

namespace Database\Seeders;

use App\Models\Interest;
use Illuminate\Database\Seeder;

class InterestSeeder extends Seeder
{
    /**
     * Add missing interests without touching existing rows.
     */
    public function run(): void
    {
        foreach (require database_path('seeders/data/interests.php') as $interest) {
            Interest::firstOrCreate(
                ['short_name' => $interest['short_name']],
                ['question_text' => $interest['question_text']],
            );
        }
    }
}
