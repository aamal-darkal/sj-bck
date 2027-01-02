<?php

namespace Tests\Feature;

use App\Models\ProviderImage;
use App\Models\ProviderProfile;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProviderImageSeeder;
use Database\Seeders\ProviderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProviderImageSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_approved_provider_has_a_photo_and_a_chosen_one_is_kept(): void
    {
        $this->seed(DatabaseSeeder::class);

        $providers = ProviderProfile::where('account_status', 'approved')->get();

        $this->assertCount(36, $providers);

        foreach ($providers as $provider) {
            Storage::disk('uploads')->assertExists($provider->main_image);
        }

        $providers[0]->update(['main_image' => 'providers/own.jpg']);
        $this->seed(ProviderImageSeeder::class);

        $this->assertSame('providers/own.jpg', $providers[0]->refresh()->main_image);
    }

    public function test_demo_albums_are_added_once_and_an_existing_album_is_kept(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(37, ProviderImage::count());

        foreach (ProviderImage::all() as $image) {
            Storage::disk('uploads')->assertExists($image->path);
        }

        $provider = ProviderSeeder::profiles()['carrental'];
        $provider->images()->delete();
        $provider->images()->create(['path' => 'providers/own.jpg', 'sort_order' => 0]);
        $this->seed(ProviderImageSeeder::class);

        $this->assertSame(['providers/own.jpg'], $provider->images()->pluck('path')->all());
        $this->assertSame(36, ProviderImage::count());
    }
}
