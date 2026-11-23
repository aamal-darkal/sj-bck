<?php

namespace Database\Seeders;

use App\Models\GroupTripRegistration;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GroupTripSeeder extends Seeder
{
    /**
     * Add missing group trips with their registrations.
     */
    public function run(): void
    {
        $providers = ProviderSeeder::profiles();
        $tourists = TouristSeeder::tourists();

        foreach (require database_path('seeders/data/group_trips.php') as $tripIndex => $tripData) {
            DB::transaction(function () use ($providers, $tourists, $tripIndex, $tripData): void {
                $startDate = today()->addDays($tripData['starts_in']);

                $trip = $providers[$tripData['provider']]->groupTrips()->firstOrCreate(
                    ['title' => $tripData['title']],
                    [
                        'program' => $tripData['program'],
                        'start_date' => $startDate,
                        'end_date' => $startDate->copy()->addDays($tripData['days'] - 1),
                        'price' => $tripData['price'],
                        'capacity' => $tripData['capacity'],
                        'status' => $tripData['status'],
                    ],
                );

                if (! $trip->wasRecentlyCreated) {
                    return;
                }

                $registeredAt = $startDate->copy()->min(today())->subDays(3);
                $touristIndex = $tripIndex * 4;

                foreach ($tripData['persons'] as $persons) {
                    GroupTripRegistration::factory()->create([
                        'trip_id' => $trip->id,
                        'user_id' => $tourists[$touristIndex++ % $tourists->count()]->id,
                        'persons' => $persons,
                        'created_at' => $registeredAt,
                        'updated_at' => $registeredAt,
                    ]);
                }

                if ($tripData['cancelled']) {
                    GroupTripRegistration::factory()->cancelled()->create([
                        'trip_id' => $trip->id,
                        'user_id' => $tourists[$touristIndex % $tourists->count()]->id,
                        'persons' => 1,
                        'created_at' => $registeredAt,
                        'updated_at' => $registeredAt,
                    ]);
                }
            });
        }
    }
}
