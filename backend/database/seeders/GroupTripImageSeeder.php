<?php

namespace Database\Seeders;

use App\Models\GroupTrip;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GroupTripImageSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Add photos, with their credits, to the demo trips that have none. Each trip gets its own copies of the files,
     * so removing a photo from a trip never touches a place.
     */
    public function run(): void
    {
        $this->refuseProduction();

        $disk = Storage::disk('uploads');
        $credits = require database_path('seeders/data/place_images.php');
        $providerIds = collect(ProviderSeeder::profiles())->pluck('id');

        foreach (require database_path('seeders/data/group_trip_images.php') as $title => $files) {
            $trip = GroupTrip::whereIn('provider_id', $providerIds)->where('title', $title)->doesntHave('images')->first();

            if ($trip === null) {
                continue;
            }

            DB::transaction(function () use ($disk, $credits, $trip, $files): void {
                foreach ($files as $sortOrder => $file) {
                    [$folder, $name] = explode('/', $file);
                    $credit = Collection::make($credits[$folder])->firstOrFail('file', $name);
                    $path = "group-trips/{$trip->id}/{$folder}-{$name}";

                    $disk->put($path, file_get_contents(database_path("seeders/images/places/{$file}")));

                    $trip->images()->create([
                        'path' => $path,
                        'author' => $credit['author'],
                        'license' => $credit['license'],
                        'license_url' => $credit['license_url'],
                        'source_url' => $credit['source_url'],
                        'sort_order' => $sortOrder,
                    ]);
                }
            });
        }
    }
}
