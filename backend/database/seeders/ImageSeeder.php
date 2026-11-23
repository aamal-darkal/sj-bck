<?php

namespace Database\Seeders;

use App\Models\Governorate;
use App\Models\PublicPlace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ImageSeeder extends Seeder
{
    /**
     * Copy the place photos to the uploads disk and add their credits, without touching existing rows.
     */
    public function run(): void
    {
        $disk = Storage::disk('uploads');
        $places = require database_path('seeders/data/places.php');
        $governorateIds = Governorate::pluck('id', 'name');

        foreach (require database_path('seeders/data/place_images.php') as $folder => $images) {
            $placeData = $places[$folder];

            $place = PublicPlace::where('governorate_id', $governorateIds[$placeData['governorate']])
                ->where('name', $placeData['name'])
                ->first();

            if ($place === null) {
                continue;
            }

            DB::transaction(function () use ($disk, $place, $folder, $images): void {
                foreach ($images as $sortOrder => $image) {
                    $path = "places/{$folder}/{$image['file']}";

                    if (! $disk->exists($path)) {
                        $disk->put($path, file_get_contents(database_path("seeders/images/places/{$folder}/{$image['file']}")));
                    }

                    $place->images()->firstOrCreate(['path' => $path], [
                        'author' => $image['author'],
                        'license' => $image['license'],
                        'license_url' => $image['license_url'],
                        'source_url' => $image['source_url'],
                        'sort_order' => $sortOrder,
                    ]);
                }

                if ($place->main_image === null) {
                    $place->update(['main_image' => "places/{$folder}/{$images[0]['file']}"]);
                }
            });
        }
    }
}
