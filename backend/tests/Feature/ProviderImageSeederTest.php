<?php

namespace Tests\Feature;

use App\Models\ProviderProfile;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProviderImageSeeder;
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
}
