<?php

namespace Database\Seeders;

use App\Models\Governorate;
use App\Models\Interest;
use App\Models\PublicPlace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PublicPlaceSeeder extends Seeder
{
    /**
     * Add missing public places with their working hours and interests, without touching existing rows.
     */
    public function run(): void
    {
        $governorateIds = Governorate::pluck('id', 'name');
        $interestIds = Interest::pluck('id', 'short_name');
        $interests = require database_path('seeders/data/interests.php');
        $profiles = require database_path('seeders/data/working_hours.php');

        foreach (require database_path('seeders/data/places.php') as $placeData) {
            DB::transaction(function () use ($placeData, $governorateIds, $interestIds, $interests, $profiles): void {
                $place = PublicPlace::firstOrCreate(
                    ['governorate_id' => $governorateIds[$placeData['governorate']], 'name' => $placeData['name']],
                    [
                        'description' => $placeData['description'],
                        'latitude' => $placeData['latitude'],
                        'longitude' => $placeData['longitude'],
                        'is_always_open' => $placeData['hours'] === null,
                        'estimated_duration_minutes' => $placeData['minutes'],
                        'entry_price' => $placeData['price'],
                        'is_outdoor' => $placeData['outdoor'],
                    ],
                );

                if (! $place->wasRecentlyCreated) {
                    return;
                }

                if ($placeData['hours'] !== null) {
                    $profile = $profiles[$placeData['hours']];

                    foreach ($profile['days'] as $day) {
                        $place->workingHours()->create([
                            'day_of_week' => $day,
                            'opens_at' => $profile['opens_at'],
                            'closes_at' => $profile['closes_at'],
                        ]);
                    }
                }

                $place->interests()->attach(array_map(
                    fn (string $code): int => $interestIds[$interests[$code]['short_name']],
                    $placeData['interests'],
                ));
            });
        }
    }
}
