<?php

namespace Database\Seeders;

use App\Models\ProviderProfile;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ProviderImageSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Give the approved demo providers a main image and an album when they have none.
     */
    public function run(): void
    {
        $this->refuseProduction();

        foreach (array_keys(require database_path('seeders/data/provider_images.php')) as $key) {
            $provider = ProviderProfile::whereRelation('user', 'email', ProviderSeeder::email($key))->whereNull('main_image')->first();

            if ($provider === null) {
                continue;
            }

            $path = "providers/{$provider->id}/demo.jpg";
            Storage::disk('uploads')->put($path, file_get_contents(database_path("seeders/images/providers/{$key}.jpg")));
            $provider->update(['main_image' => $path]);
        }

        foreach (require database_path('seeders/data/provider_gallery.php') as $key => $sources) {
            $provider = ProviderProfile::whereRelation('user', 'email', ProviderSeeder::email($key))->whereDoesntHave('images')->first();

            if ($provider === null) {
                continue;
            }

            foreach (array_keys($sources) as $order) {
                $number = $order + 1;
                $path = "providers/{$provider->id}/demo-{$number}.jpg";
                Storage::disk('uploads')->put($path, file_get_contents(database_path("seeders/images/providers/gallery/{$key}/{$number}.jpg")));
                $provider->images()->create(['path' => $path, 'sort_order' => $order]);
            }
        }
    }
}
